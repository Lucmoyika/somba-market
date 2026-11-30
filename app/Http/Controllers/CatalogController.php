<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->availableForPurchase()
            ->with(['category:id,name', 'store:id,name'])
            ->latest()
            ->take(8)
            ->get()
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'category' => $product->category->name,
                'vendor' => $product->store->name,
                'price' => $product->price,
                'currency' => $product->currency,
                'stock' => $product->stock,
                'image' => $product->image_url,
                'alt' => $product->name,
                'is_demo' => $product->is_demo,
            ])
            ->all();

        if ($products === []) {
            $products = $this->demoProducts();
        }

        $navigationCategories = Category::query()
            ->where('is_active', true)
            ->whereHas('products', fn ($query) => $query->availableForPurchase())
            ->orderBy('name')
            ->get(['id', 'name', 'slug'])
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ])
            ->all();

        if ($navigationCategories === []) {
            $navigationCategories = collect($products)
                ->groupBy('category')
                ->map(fn ($items, string $name) => [
                    'name' => $name,
                    'slug' => Str::slug($name),
                ])
                ->values()
                ->all();
        }

        $categoryImages = Product::query()
            ->availableForPurchase()
            ->whereNotNull('image_url')
            ->selectRaw('MAX(products.id) as id')
            ->groupBy('products.category_id')
            ->pluck('id');
        $categoryImages = Product::query()
            ->whereKey($categoryImages)
            ->pluck('image_url', 'category_id');
        $featuredProductsByCategory = collect($products)->keyBy('category');
        $categoryCards = collect($navigationCategories)
            ->map(fn (array $category) => [
                'name' => $category['name'],
                'slug' => $category['slug'],
                'image' => ($category['id'] ?? null) !== null
                    ? $categoryImages->get($category['id']) ?? data_get($featuredProductsByCategory->get($category['name']), 'image')
                    : data_get($featuredProductsByCategory->get($category['name']), 'image'),
            ])
            ->values()
            ->all();

        $categories = collect($categoryCards)
            ->pluck('name')
            ->prepend(__('All'))
            ->all();
        $requestedCategory = $request->query('category');
        $selectedCategory = is_string($requestedCategory)
            ? collect($categoryCards)->firstWhere('slug', $requestedCategory)
            : null;
        $activeCategory = $selectedCategory['name'] ?? __('All');

        $hasDemoProducts = collect($products)->contains('is_demo', true);

        return view('welcome', compact(
            'activeCategory',
            'categories',
            'categoryCards',
            'hasDemoProducts',
            'navigationCategories',
            'products',
        ));
    }

    private function demoProducts(): array
    {
        return [
            [
                'name' => __('Fresh produce basket'),
                'slug' => 'demo-fresh-produce-basket',
                'category' => __('Food'),
                'vendor' => __('Sample store'),
                'price' => '18500.00',
                'currency' => 'CDF',
                'stock' => 20,
                'image' => 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=900&q=85',
                'alt' => __('Fresh colorful vegetables'),
                'is_demo' => true,
            ],
            [
                'name' => __('Freshly ground coffee'),
                'slug' => 'demo-freshly-ground-coffee',
                'category' => __('Food'),
                'vendor' => __('Sample store'),
                'price' => '12000.00',
                'currency' => 'CDF',
                'stock' => 15,
                'image' => 'https://images.unsplash.com/photo-1445116572660-236099ec97a0?auto=format&fit=crop&w=900&q=85',
                'alt' => __('A cup of freshly brewed coffee'),
                'is_demo' => true,
            ],
            [
                'name' => __('Artisan bread'),
                'slug' => 'demo-artisan-bread',
                'category' => __('Food'),
                'vendor' => __('Sample store'),
                'price' => '4500.00',
                'currency' => 'CDF',
                'stock' => 12,
                'image' => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?auto=format&fit=crop&w=900&q=85',
                'alt' => __('Freshly baked artisan bread'),
                'is_demo' => true,
            ],
            [
                'name' => __('Urban backpack'),
                'slug' => 'demo-urban-backpack',
                'category' => __('Fashion'),
                'vendor' => __('Sample store'),
                'price' => '32000.00',
                'currency' => 'CDF',
                'stock' => 8,
                'image' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=85',
                'alt' => __('City backpack'),
                'is_demo' => true,
            ],
            [
                'name' => __('Everyday sneakers'),
                'slug' => 'demo-everyday-sneakers',
                'category' => __('Fashion'),
                'vendor' => __('Sample store'),
                'price' => '48000.00',
                'currency' => 'CDF',
                'stock' => 6,
                'image' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=900&q=85',
                'alt' => __('Red sneakers'),
                'is_demo' => true,
            ],
            [
                'name' => __('Wireless headphones'),
                'slug' => 'demo-wireless-headphones',
                'category' => __('Electronics'),
                'vendor' => __('Sample store'),
                'price' => '67500.00',
                'currency' => 'CDF',
                'stock' => 5,
                'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=900&q=85',
                'alt' => __('Wireless headphones'),
                'is_demo' => true,
            ],
            [
                'name' => __('Table lamp'),
                'slug' => 'demo-table-lamp',
                'category' => __('Home goods'),
                'vendor' => __('Sample store'),
                'price' => '27000.00',
                'currency' => 'CDF',
                'stock' => 9,
                'image' => 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=900&q=85',
                'alt' => __('Home table lamp'),
                'is_demo' => true,
            ],
            [
                'name' => __('Minimalist watch'),
                'slug' => 'demo-minimalist-watch',
                'category' => __('Fashion'),
                'vendor' => __('Sample store'),
                'price' => '55000.00',
                'currency' => 'CDF',
                'stock' => 4,
                'image' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=85',
                'alt' => __('Minimalist wristwatch'),
                'is_demo' => true,
            ],
        ];
    }

    public function show(string $slug): View
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->availableForPurchase()
            ->with(['category:id,name', 'store:id,name,description,city'])
            ->firstOrFail();

        return view('products.show', compact('product'));
    }
}
