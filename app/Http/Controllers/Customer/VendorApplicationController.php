<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Store;
use App\Models\User;
use App\Models\Vendor;
use App\Services\VendorApplicationAttachmentService;
use App\Services\StoreReviewNotificationService;
use App\Services\VendorService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VendorApplicationController extends Controller
{
    private const EDITABLE_STATUSES = [
        Vendor::STATUS_PENDING,
        Vendor::STATUS_NEEDS_INFORMATION,
        Vendor::STATUS_REJECTED,
    ];

    public function __construct(
        private readonly VendorService $vendors,
        private readonly VendorApplicationAttachmentService $attachments,
        private readonly StoreReviewNotificationService $storeNotifications,
    ) {}

    public function show(Request $request): View
    {
        $vendor = $request->user()->vendor()
            ->where('is_demo', false)
            ->with([
                'stores' => fn ($query) => $query->where('is_demo', false)->oldest('id'),
                'stores.businessCategory',
                'stores.attachments',
                'reviewEvents.actor',
                'attachments.uploader',
            ])
            ->first();

        $store = $vendor?->stores->first();
        $draftProducts = $store
            ? $store->products()->where('is_demo', false)->where('status', 'draft')->with('category')->latest()->get()
            : collect();

        return view('customer.vendor-application', [
            'vendor' => $vendor,
            'store' => $store,
            'categories' => Category::query()
                ->where('is_active', true)
                ->where('is_store_category', true)
                ->orderBy('name')
                ->get(),
            'productCategories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'draftProducts' => $draftProducts,
            'canEditApplication' => ! $vendor || in_array($vendor->status, self::EDITABLE_STATUSES, true),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->show($request);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->vendor()->where('is_demo', false)->exists(), 409, __('A vendor application already exists.'));

        $validated = $request->validate($this->applicationRules());

        $result = DB::transaction(function () use ($user, $validated): ?array {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($lockedUser->vendor()->exists()) {
                return null;
            }

            $vendor = $lockedUser->vendor()->create([
                'name' => trim($validated['name']),
                'slug' => $this->uniqueVendorSlug($validated['name'], null, $user->id),
                'phone' => trim($validated['phone']),
                'email' => filled($validated['email'] ?? null) ? trim($validated['email']) : $user->email,
                'description' => trim($validated['description']),
                'status' => Vendor::STATUS_PENDING,
                'is_demo' => false,
            ]);

            $store = $vendor->stores()->create($this->storeData($validated) + [
                'slug' => $this->uniqueStoreSlug($validated['store_name']),
                'status' => Store::STATUS_PENDING,
                'is_demo' => false,
            ]);

            $vendor->reviewEvents()->create([
                'actor_id' => $user->id,
                'actor_name' => $user->name,
                'action' => 'submitted',
                'from_status' => null,
                'to_status' => Vendor::STATUS_PENDING,
            ]);

            return [$vendor, $store];
        });

        if (! $result) {
            return back()->withErrors(['application' => __('A vendor application already exists.')])->withInput();
        }

        [$vendor, $store] = $result;
        $this->storeAttachments($request, $user, $vendor, $store);
        $this->storeNotifications->notifyPendingStore($store);

        return redirect()->route('customer.vendor-application.create')
            ->with('success', __('Your vendor application has been submitted for review.'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user->vendor()->where('is_demo', false)->firstOrFail();
        abort_unless(in_array($vendor->status, self::EDITABLE_STATUSES, true), 403);

        $validated = $request->validate($this->applicationRules());

        [$vendor, $store] = DB::transaction(function () use ($user, $vendor, $validated): array {
            $lockedVendor = Vendor::query()->lockForUpdate()->findOrFail($vendor->id);
            abort_unless(in_array($lockedVendor->status, self::EDITABLE_STATUSES, true), 403);

            $lockedVendor = $this->vendors->update($lockedVendor, [
                'name' => $validated['name'],
                'slug' => $this->uniqueVendorSlug($validated['name'], $lockedVendor, $user->id),
                'phone' => $validated['phone'] ?? null,
                'email' => filled($validated['email'] ?? null) ? trim($validated['email']) : $user->email,
                'description' => trim($validated['description']),
            ], $user);

            $store = $lockedVendor->stores()->where('is_demo', false)->oldest('id')->lockForUpdate()->first();
            $storeData = $this->storeData($validated);

            if ($store) {
                $storeData['slug'] = $this->uniqueStoreSlug($validated['store_name'], $store);
                $store->fill($storeData)->save();
            } else {
                $store = $lockedVendor->stores()->create($storeData + [
                    'slug' => $this->uniqueStoreSlug($validated['store_name']),
                    'status' => Store::STATUS_PENDING,
                    'is_demo' => false,
                ]);
            }

            if (in_array($lockedVendor->status, [Vendor::STATUS_NEEDS_INFORMATION, Vendor::STATUS_REJECTED], true)) {
                $lockedVendor = $this->vendors->resubmit($lockedVendor, $user);
            }

            return [$lockedVendor, $store];
        });

        $this->storeAttachments($request, $user, $vendor, $store);
        $this->storeNotifications->notifyPendingStore($store);

        return redirect()->route('customer.vendor-application.create')
            ->with('success', __('Your application details have been updated.'));
    }

    private function applicationRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
            'store_name' => ['required', 'string', 'max:255'],
            'store_description' => ['nullable', 'string', 'max:5000'],
            'store_phone' => ['nullable', 'string', 'max:30'],
            'store_email' => ['nullable', 'email', 'max:255'],
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->where('is_store_category', true)->where('is_active', true)),
            ],
            'address' => ['nullable', 'string', 'max:2000'],
            'city' => ['required', 'string', 'max:120'],
            'province' => ['required', 'string', 'max:120'],
            'commune' => ['required', 'string', 'max:120'],
            'neighborhood' => ['required', 'string', 'max:120'],
            'avenue' => ['nullable', 'string', 'max:120'],
            'parcel_number' => ['nullable', 'string', 'max:60'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'storefront_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'store_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'identity_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'business_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    private function storeData(array $validated): array
    {
        return [
            'name' => $validated['store_name'],
            'description' => $validated['store_description'] ?? null,
            'phone' => $validated['store_phone'] ?? null,
            'email' => $validated['store_email'] ?? null,
            'category_id' => $validated['category_id'],
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'],
            'province' => $validated['province'],
            'commune' => $validated['commune'],
            'neighborhood' => $validated['neighborhood'],
            'avenue' => $validated['avenue'] ?? null,
            'parcel_number' => $validated['parcel_number'] ?? null,
            'landmark' => $validated['landmark'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
        ];
    }

    private function storeAttachments(Request $request, User $user, Vendor $vendor, Store $store): void
    {
        foreach ([
            'identity_document' => ['identity_document', 'private', null],
            'business_document' => ['business_document', 'private', $store],
            'storefront_photo' => ['storefront_photo', 'public', $store],
            'store_logo' => ['store_logo', 'public', $store],
        ] as $field => [$type, $visibility, $attachmentStore]) {
            if ($request->hasFile($field)) {
                $this->attachments->store(
                    $vendor,
                    $attachmentStore,
                    $user,
                    $type,
                    $visibility,
                    $request->file($field),
                );
            }
        }
    }

    private function uniqueVendorSlug(string $name, ?Vendor $ignore = null, ?int $userId = null): string
    {
        $base = Str::slug($name) ?: 'vendor';
        if ($userId !== null) {
            $base .= '-'.$userId;
        }
        $slug = $base;
        $suffix = 1;

        while (Vendor::query()->where('slug', $slug)->when($ignore, fn (Builder $query) => $query->where('id', '!=', $ignore->id))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    private function uniqueStoreSlug(string $name, ?Store $ignore = null): string
    {
        $base = Str::slug($name) ?: 'store';
        $slug = $base;
        $suffix = 2;

        while (Store::query()->where('slug', $slug)->when($ignore, fn (Builder $query) => $query->where('id', '!=', $ignore->id))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
