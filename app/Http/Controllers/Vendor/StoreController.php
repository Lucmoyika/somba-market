<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Store;
use App\Services\StoreReviewNotificationService;
use App\Support\PaginationSize;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreController extends Controller
{
    public function __construct(private readonly StoreReviewNotificationService $storeNotifications) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Store::class);

        $stores = Store::query()
            ->whereHas('vendor', fn ($query) => $query->where('user_id', $request->user()->id))
            ->withCount('products')
            ->latest()
            ->paginate(PaginationSize::fromRequest($request))
            ->withQueryString();

        return view('vendor.stores.index', compact('stores'));
    }

    public function create(): View
    {
        Gate::authorize('create', Store::class);

        $categories = $this->activeStoreCategories();

        return view('vendor.stores.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Store::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where(fn ($query) => $query->where('is_active', true)->where('is_store_category', true))],
            'description' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['required', 'string', 'max:120'],
            'province' => ['required', 'string', 'max:120'],
            'commune' => ['required', 'string', 'max:120'],
            'neighborhood' => ['required', 'string', 'max:120'],
            'avenue' => ['nullable', 'string', 'max:160'],
            'parcel_number' => ['nullable', 'string', 'max:80'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
        ]);

        $vendor = $request->user()->vendor;
        $store = $vendor->stores()->create([
            ...$validated,
            'slug' => $this->uniqueSlug($validated['name']),
            'status' => Store::STATUS_PENDING,
        ]);
        $this->storeNotifications->notifyPendingStore($store);

        return redirect()
            ->route('vendor.stores.index')
            ->with('success', __('Your store has been submitted for review.'));
    }

    public function edit(Request $request, Store $store): View
    {
        Gate::authorize('update', $store);

        $categories = $this->activeStoreCategories($store->category_id);

        return view('vendor.stores.edit', compact('categories', 'store'));
    }

    public function update(Request $request, Store $store): RedirectResponse
    {
        Gate::authorize('update', $store);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where(fn ($query) => $query->where('is_active', true)->where('is_store_category', true))],
            'description' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['required', 'string', 'max:120'],
            'province' => ['required', 'string', 'max:120'],
            'commune' => ['required', 'string', 'max:120'],
            'neighborhood' => ['required', 'string', 'max:120'],
            'avenue' => ['nullable', 'string', 'max:160'],
            'parcel_number' => ['nullable', 'string', 'max:80'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
        ]);

        $validated['slug'] = $this->uniqueSlug($validated['name'], $store);
        $validated['status'] = Store::STATUS_PENDING;
        $store->update($validated);
        $this->storeNotifications->notifyPendingStore($store);

        return redirect()
            ->route('vendor.stores.index')
            ->with('success', __('Your store changes have been submitted for review.'));
    }

    public function destroy(Store $store): RedirectResponse
    {
        Gate::authorize('delete', $store);

        if ($store->products()->exists()) {
            return back()->withErrors([
                'store' => __('A store with products cannot be deleted. Archive or remove its products first.'),
            ]);
        }

        $store->delete();

        return redirect()
            ->route('vendor.stores.index')
            ->with('success', __('Your store has been deleted.'));
    }

    private function uniqueSlug(string $name, ?Store $store = null): string
    {
        $base = Str::slug($name) ?: Str::random(8);
        $slug = $base;
        $suffix = 2;

        while (Store::query()
            ->where('slug', $slug)
            ->when($store, fn ($query) => $query->whereKeyNot($store->id))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    private function activeStoreCategories(?int $selectedCategoryId = null)
    {
        return Category::query()
            ->where('is_active', true)
            ->where(function ($query) use ($selectedCategoryId): void {
                $query->where('is_store_category', true)
                    ->when($selectedCategoryId !== null, fn ($categoryQuery) => $categoryQuery->orWhere('id', $selectedCategoryId));
            })
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
