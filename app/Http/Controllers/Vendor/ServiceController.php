<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\ServiceCategory;
use App\Models\Store;
use App\Models\StoreService;
use App\Support\PaginationSize;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $services = StoreService::query()
            ->whereHas('store.vendor', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with(['store:id,name,province', 'category:id,name'])
            ->latest()
            ->paginate(PaginationSize::fromRequest($request))
            ->withQueryString();

        return view('vendor.services.index', compact('services'));
    }

    public function create(Request $request): View
    {
        $stores = $this->ownedStores($request)->orderBy('name')->get(['id', 'name', 'status']);
        $categories = $this->activeCategories();

        return view('vendor.services.create', compact('categories', 'stores'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);
        $store = $this->ownedStores($request)->findOrFail($validated['store_id']);

        $store->services()->create([
            ...$validated,
            'slug' => $this->uniqueSlug($validated['name']),
            'status' => StoreService::STATUS_ACTIVE,
        ]);

        return to_route('vendor.services.index')
            ->with('success', __('Your service is published for customers in :province.', [
                'province' => $store->province ?: __('all provinces'),
            ]));
    }

    public function edit(Request $request, StoreService $service): View
    {
        $service = $this->ownedServices($request)->with('store:id,name')->findOrFail($service->id);
        $categories = $this->activeCategories($service->category_id);

        return view('vendor.services.edit', compact('categories', 'service'));
    }

    public function update(Request $request, StoreService $service): RedirectResponse
    {
        $service = $this->ownedServices($request)->findOrFail($service->id);
        $validated = $this->validatedData($request, $service);
        $validated['slug'] = $this->uniqueSlug($validated['name'], $service);
        $service->update($validated);

        return to_route('vendor.services.index')
            ->with('success', __('Your service has been updated.'));
    }

    public function destroy(Request $request, StoreService $service): RedirectResponse
    {
        $service = $this->ownedServices($request)->findOrFail($service->id);

        if ($service->bookings()->exists()) {
            $service->update(['status' => StoreService::STATUS_DRAFT]);

            return to_route('vendor.services.index')
                ->with('success', __('This service was unpublished because it has customer requests.'));
        }

        $service->delete();

        return to_route('vendor.services.index')
            ->with('success', __('Your service has been deleted.'));
    }

    private function validatedData(Request $request, ?StoreService $service = null): array
    {
        $rules = [
            'category_id' => ['required', 'integer', Rule::exists('service_categories', 'id')->where('is_active', true)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'booking_mode' => ['required', Rule::in([StoreService::MODE_QUOTE, StoreService::MODE_DIRECT, StoreService::MODE_BOTH])],
            'pricing_type' => ['required', Rule::in(['fixed', 'starting_from', 'hourly', 'daily', 'quote'])],
            'price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'currency' => ['required', Rule::in(['CDF', 'USD'])],
            'duration_minutes' => ['nullable', 'integer', 'between:1,1440'],
        ];

        if ($service === null) {
            $rules['store_id'] = ['required', 'integer', Rule::exists('stores', 'id')];
        }

        $validator = Validator::make($request->all(), $rules);
        $validator->after(function ($validator) use ($request): void {
            $mode = $request->input('booking_mode');
            $price = $request->input('price');

            if (in_array($mode, [StoreService::MODE_DIRECT, StoreService::MODE_BOTH], true) && (! is_numeric($price) || (float) $price < 0)) {
                $validator->errors()->add('price', __('A price is required for direct bookings.'));
            }

            if (in_array($mode, [StoreService::MODE_DIRECT, StoreService::MODE_BOTH], true)
                && $request->input('pricing_type') === 'quote') {
                $validator->errors()->add('pricing_type', __('Choose a fixed or time-based price for direct bookings.'));
            }
        });

        $validated = $validator->validate();

        if ($validated['booking_mode'] === StoreService::MODE_QUOTE) {
            $validated['pricing_type'] = 'quote';
            $validated['price'] = null;
        }

        return $validated;
    }

    private function ownedStores(Request $request)
    {
        return Store::query()
            ->whereHas('vendor', fn ($query) => $query->where('user_id', $request->user()->id));
    }

    private function ownedServices(Request $request)
    {
        return StoreService::query()
            ->whereHas('store.vendor', fn ($query) => $query->where('user_id', $request->user()->id));
    }

    private function activeCategories(?int $selectedId = null)
    {
        return ServiceCategory::query()
            ->where(function ($query) use ($selectedId): void {
                $query->where(function ($activeQuery): void {
                    $activeQuery->where('is_active', true)->whereNotNull('parent_id');
                });

                if ($selectedId !== null) {
                    $query->orWhere('id', $selectedId);
                }
            })
            ->with('parent:id,name')
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name']);
    }

    private function uniqueSlug(string $name, ?StoreService $service = null): string
    {
        $base = Str::slug($name) ?: Str::random(8);
        $slug = $base;
        $suffix = 2;

        while (StoreService::query()
            ->where('slug', $slug)
            ->when($service, fn ($query) => $query->whereKeyNot($service->id))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
