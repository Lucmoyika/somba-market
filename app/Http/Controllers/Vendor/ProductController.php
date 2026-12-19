<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Support\PaginationSize;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Product::class);

        $products = Product::query()
            ->where('is_demo', false)
            ->whereHas('store.vendor', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with(['store:id,name', 'category:id,name'])
            ->latest()
            ->paginate(PaginationSize::fromRequest($request))
            ->withQueryString();

        return view('vendor.products.index', compact('products'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Product::class);

        $stores = $this->ownedStores($request)->orderBy('name')->get(['id', 'name']);
        $categories = Category::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('vendor.products.create', compact('stores', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);
        $store = $this->ownedStores($request)->findOrFail($validated['store_id']);
        Gate::authorize('create', [Product::class, $store]);

        $store->products()->create([
            ...$validated,
            'slug' => $this->uniqueSlug($validated['name']),
            'currency' => config('somba.platform.default_currency', 'CDF'),
            'is_demo' => false,
            'status' => Product::STATUS_DRAFT,
        ]);

        return redirect()
            ->route('vendor.products.index')
            ->with('success', __('Your product has been saved as a draft for review.'));
    }

    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);

        $categories = Category::query()
            ->where('is_active', true)
            ->orWhere('id', $product->category_id)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('vendor.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $validated = $this->validatedData($request, $product);
        $validated['slug'] = $this->uniqueSlug($validated['name'], $product);
        $validated['status'] = Product::STATUS_DRAFT;
        $product->update($validated);

        return redirect()
            ->route('vendor.products.index')
            ->with('success', __('Your product changes were saved and sent for review.'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        if ($product->isActive()) {
            return back()->withErrors([
                'product' => __('Published products cannot be deleted. Archive them instead.'),
            ]);
        }

        $product->delete();

        return redirect()
            ->route('vendor.products.index')
            ->with('success', __('Your product has been deleted.'));
    }

    private function validatedData(Request $request, ?Product $product = null): array
    {
        $storeId = $product?->store_id ?? $request->input('store_id');

        $rules = [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'brand' => ['nullable', 'string', 'max:120'],
            'sku' => ['nullable', 'string', 'max:255', Rule::unique('products', 'sku')
                ->where('store_id', $storeId)
                ->ignore($product?->id)],
            'price' => ['required', 'numeric', 'min:0.01'],
            'stock' => ['required', 'integer', 'min:0'],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'gallery_images' => ['nullable', 'array', 'max:4'],
            'gallery_images.*' => ['nullable', 'url', 'max:2048'],
        ];

        if ($product === null) {
            $rules['store_id'] = ['required', 'integer', Rule::exists('stores', 'id')];
        }

        $validated = $request->validate($rules);
        $galleryImages = array_values(array_filter(
            $validated['gallery_images'] ?? [],
            fn ($url) => is_string($url) && $url !== '',
        ));
        $validated['gallery_images'] = $galleryImages === [] ? null : $galleryImages;

        return $validated;
    }

    private function ownedStores(Request $request)
    {
        return Store::query()
            ->whereHas('vendor', fn ($query) => $query->where('user_id', $request->user()->id));
    }

    private function uniqueSlug(string $name, ?Product $product = null): string
    {
        $base = Str::slug($name) ?: Str::random(8);
        $slug = $base;
        $suffix = 2;

        while (Product::query()
            ->where('slug', $slug)
            ->when($product, fn ($query) => $query->whereKeyNot($product->id))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
