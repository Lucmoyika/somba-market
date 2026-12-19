<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\PaginationSize;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->where('is_demo', false)
            ->with(['store.vendor', 'category'])
            ->orderByRaw("CASE status WHEN 'draft' THEN 0 WHEN 'active' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(PaginationSize::fromRequest($request))
            ->withQueryString();

        return view('admin.products.index', compact('products'));
    }

    public function activate(Product $product): RedirectResponse
    {
        if ($product->is_demo) {
            return back()->withErrors([
                'product' => __('Les produits de démonstration ne peuvent pas être publiés.'),
            ]);
        }

        if ($product->price <= 0) {
            return back()->withErrors([
                'product' => __('A product must have a positive price before publication.'),
            ]);
        }

        if (! $product->store->isActive() || ! $product->store->vendor->isActive()) {
            return back()->withErrors([
                'product' => __('Activez d’abord le commerçant et sa boutique avant de publier ce produit.'),
            ]);
        }

        if (! $product->category->is_active) {
            return back()->withErrors([
                'product' => __('Activez d’abord la catégorie de ce produit.'),
            ]);
        }

        $product->update(['status' => Product::STATUS_ACTIVE]);

        return back()->with('success', __('Le produit est maintenant publié.'));
    }

    public function archive(Product $product): RedirectResponse
    {
        if ($product->is_demo) {
            return back()->withErrors([
                'product' => __('Les produits de démonstration ne peuvent pas être modifiés.'),
            ]);
        }

        $product->update([
            'is_featured' => false,
            'status' => Product::STATUS_ARCHIVED,
        ]);

        return back()->with('success', __('Le produit a été archivé.'));
    }

    public function toggleFeatured(Product $product): RedirectResponse
    {
        if ($product->is_demo) {
            return back()->withErrors([
                'product' => __('Demo products cannot be featured.'),
            ]);
        }

        if (! $product->is_featured
            && ($product->stock < 1 || ! Product::query()->availableForPurchase()->whereKey($product->id)->exists())) {
            return back()->withErrors([
                'product' => __('Only published products in stock can be featured.'),
            ]);
        }

        $product->update(['is_featured' => ! $product->is_featured]);

        return back()->with('success', $product->is_featured
            ? __('Product added to featured products.')
            : __('Product removed from featured products.'));
    }
}
