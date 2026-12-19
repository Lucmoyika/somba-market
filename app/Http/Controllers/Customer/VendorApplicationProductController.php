<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VendorApplicationProductController extends Controller
{
    private const APPLICATION_STATUSES = [
        Vendor::STATUS_PENDING,
        Vendor::STATUS_UNDER_REVIEW,
        Vendor::STATUS_NEEDS_INFORMATION,
        Vendor::STATUS_REJECTED,
    ];

    public function store(Request $request): RedirectResponse
    {
        [, $store] = $this->candidateStore($request);
        $validated = $this->validatedData($request, $store);

        $store->products()->create([
            ...$validated,
            'slug' => $this->uniqueSlug($validated['name']),
            'currency' => config('somba.platform.default_currency', 'CDF'),
            'is_demo' => false,
            'status' => Product::STATUS_DRAFT,
        ]);

        return redirect()->route('customer.vendor-application.create')
            ->with('success', __('Your product has been saved as a draft for review.'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        [, $store] = $this->candidateStore($request);
        abort_unless($product->store_id === $store->id && ! $product->is_demo && $product->status === Product::STATUS_DRAFT, 404);

        $validated = $this->validatedData($request, $store, $product);
        $product->update([
            ...$validated,
            'slug' => $this->uniqueSlug($validated['name'], $product),
            'status' => Product::STATUS_DRAFT,
        ]);

        return redirect()->route('customer.vendor-application.create')
            ->with('success', __('Your product changes were saved and sent for review.'));
    }

    private function candidateStore(Request $request): array
    {
        $vendor = $request->user()->vendor()->where('is_demo', false)->firstOrFail();
        abort_unless(in_array($vendor->status, self::APPLICATION_STATUSES, true), 403);

        $store = $vendor->stores()->where('is_demo', false)->oldest('id')->firstOrFail();

        return [$vendor, $store];
    }

    private function validatedData(Request $request, Store $store, ?Product $product = null): array
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'brand' => ['nullable', 'string', 'max:120'],
            'sku' => ['nullable', 'string', 'max:255', Rule::unique('products', 'sku')
                ->where('store_id', $store->id)
                ->ignore($product?->id)],
            'price' => ['required', 'numeric', 'min:0.01'],
            'stock' => ['required', 'integer', 'min:0'],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'gallery_images' => ['nullable', 'array', 'max:4'],
            'gallery_images.*' => ['nullable', 'url', 'max:2048'],
        ]);

        $galleryImages = array_values(array_filter(
            $validated['gallery_images'] ?? [],
            fn ($url) => is_string($url) && $url !== '',
        ));
        $validated['gallery_images'] = $galleryImages === [] ? null : $galleryImages;

        return $validated;
    }

    private function uniqueSlug(string $name, ?Product $ignore = null): string
    {
        $base = Str::slug($name) ?: Str::random(8);
        $slug = $base;
        $suffix = 2;

        while (Product::query()
            ->where('slug', $slug)
            ->when($ignore, fn ($query) => $query->where('id', '!=', $ignore->id))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
