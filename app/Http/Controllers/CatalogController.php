<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\Vendor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $cityOptions = Store::query()
            ->where('status', Store::STATUS_ACTIVE)
            ->whereHas('vendor', fn ($query) => $query->where('status', Vendor::STATUS_ACTIVE))
            ->whereNotNull('city')
            ->whereHas('products', fn ($query) => $query->availableForPurchase())
            ->distinct()
            ->orderBy('city')
            ->pluck('city')
            ->all();
        $requestedCity = $request->query('city');
        $activeCity = is_string($requestedCity) && in_array($requestedCity, $cityOptions, true)
            ? $requestedCity
            : '';
        $location = $request->session()->get('catalog_location');
        $hasLocation = is_array($location)
            && isset($location['latitude'], $location['longitude']);
        $requestedSearch = $request->query('q');
        $activeSearch = is_string($requestedSearch) ? mb_substr(trim($requestedSearch), 0, 120) : '';

        $productQuery = Product::query()
            ->availableForPurchase()
            ->with(['category:id,name', 'store:id,name,slug,city,latitude,longitude'])
            ->when($activeSearch !== '', function ($query) use ($activeSearch) {
                $term = '%'.$activeSearch.'%';

                $query->where(function ($searchQuery) use ($term) {
                    $searchQuery
                        ->where('products.name', 'like', $term)
                        ->orWhere('products.description', 'like', $term)
                        ->orWhereHas('category', fn ($categoryQuery) => $categoryQuery->where('name', 'like', $term))
                        ->orWhereHas('store', fn ($storeQuery) => $storeQuery
                            ->where('name', 'like', $term)
                            ->orWhere('city', 'like', $term));
                });
            })
            ->when($activeCity !== '', fn ($query) => $query->whereHas(
                'store',
                fn ($storeQuery) => $storeQuery->where('city', $activeCity),
            ));

        if ($hasLocation) {
            $latitude = (float) $location['latitude'];
            $longitude = (float) $location['longitude'];
            $longitudeScaleSquared = cos(deg2rad($latitude)) ** 2;

            $productQuery
                ->select('products.*')
                ->join('stores as nearby_stores', 'nearby_stores.id', '=', 'products.store_id')
                ->orderByDesc('products.is_featured')
                ->orderByRaw('CASE WHEN nearby_stores.latitude IS NULL OR nearby_stores.longitude IS NULL THEN 1 ELSE 0 END')
                ->orderByRaw(
                    '((nearby_stores.latitude - ?) * (nearby_stores.latitude - ?) + (nearby_stores.longitude - ?) * (nearby_stores.longitude - ?) * ?)',
                    [$latitude, $latitude, $longitude, $longitude, $longitudeScaleSquared],
                )
                ->orderByDesc('products.id')
                ->take(8);
        } else {
            $productQuery
                ->orderByDesc('is_featured')
                ->latest()
                ->take(8);
        }

        $products = $productQuery->get()
            ->map(fn (Product $product) => $this->publicProductData(
                $product,
                $hasLocation ? $location : null,
            ))
            ->values()
            ->all();

        if ($products === [] && $activeCity === '' && ! $hasLocation && $activeSearch === '') {
            $products = $this->demoProducts();
        }

        $featuredProducts = collect($products)
            ->filter(fn (array $product) => $product['is_featured'] ?? false)
            ->values()
            ->all();
        $regularProducts = collect($products)
            ->reject(fn (array $product) => $product['is_featured'] ?? false)
            ->values()
            ->all();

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
        $activeCategorySlug = $selectedCategory['slug'] ?? '';
        $categorySlugs = collect($categoryCards)->pluck('slug', 'name')->all();
        $nearbyStores = $this->nearbyStores($activeCity, $hasLocation ? $location : null);

        $hasDemoProducts = collect($products)->contains('is_demo', true);

        return view('welcome', compact(
            'activeSearch',
            'activeCategory',
            'activeCategorySlug',
            'activeCity',
            'categories',
            'categoryCards',
            'categorySlugs',
            'cityOptions',
            'featuredProducts',
            'hasLocation',
            'hasDemoProducts',
            'navigationCategories',
            'nearbyStores',
            'products',
            'regularProducts',
        ));
    }

    public function storeLocation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'city' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:120'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        $request->session()->put('catalog_location', [
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
        ]);

        return redirect()->route('home', array_filter([
            'category' => $validated['category'] ?? null,
            'city' => $validated['city'] ?? null,
            'q' => $validated['q'] ?? null,
        ]));
    }

    public function clearLocation(Request $request): RedirectResponse
    {
        $request->session()->forget('catalog_location');
        $validated = $request->validate([
            'city' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:120'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        return redirect()->route('home', array_filter([
            'category' => $validated['category'] ?? null,
            'city' => $validated['city'] ?? null,
            'q' => $validated['q'] ?? null,
        ]));
    }

    public function showStore(string $slug): View
    {
        $store = Store::query()
            ->where('slug', $slug)
            ->where('status', Store::STATUS_ACTIVE)
            ->whereHas('vendor', fn ($query) => $query->where('status', Vendor::STATUS_ACTIVE))
            ->firstOrFail();

        $products = Product::query()
            ->availableForPurchase()
            ->where('store_id', $store->id)
            ->with(['category:id,name', 'store:id,name,slug,city,latitude,longitude'])
            ->orderByDesc('is_featured')
            ->latest()
            ->get()
            ->map(fn (Product $product) => $this->publicProductData($product))
            ->all();

        $storeImage = $products[0]['image'] ?? null;

        return view('stores.show', compact('products', 'store', 'storeImage'));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function nearbyStores(string $city, ?array $location): array
    {
        $hasLocation = $location !== null;
        $query = Store::query()
            ->where('stores.status', Store::STATUS_ACTIVE)
            ->whereHas('vendor', fn ($vendorQuery) => $vendorQuery->where('status', Vendor::STATUS_ACTIVE))
            ->whereHas('products', fn ($productQuery) => $productQuery->availableForPurchase())
            ->withCount(['products as available_products_count' => fn ($productQuery) => $productQuery->availableForPurchase()])
            ->addSelect([
                'preview_image' => Product::query()
                    ->availableForPurchase()
                    ->select('image_url')
                    ->whereColumn('store_id', 'stores.id')
                    ->whereNotNull('image_url')
                    ->latest('products.id')
                    ->limit(1),
            ])
            ->when($city !== '', fn ($storeQuery) => $storeQuery->where('city', $city));

        if ($hasLocation) {
            $latitude = (float) $location['latitude'];
            $longitude = (float) $location['longitude'];
            $longitudeScaleSquared = cos(deg2rad($latitude)) ** 2;

            $query
                ->orderByRaw('CASE WHEN stores.latitude IS NULL OR stores.longitude IS NULL THEN 1 ELSE 0 END')
                ->orderByRaw(
                    '((stores.latitude - ?) * (stores.latitude - ?) + (stores.longitude - ?) * (stores.longitude - ?) * ?)',
                    [$latitude, $latitude, $longitude, $longitude, $longitudeScaleSquared],
                );
        } else {
            $query->orderByDesc('stores.created_at');
        }

        return $query
            ->orderByDesc('stores.id')
            ->take(4)
            ->get()
            ->map(fn (Store $store) => [
                'slug' => $store->slug,
                'name' => $store->name,
                'city' => $store->city,
                'address' => $store->address,
                'preview_image' => $store->preview_image,
                'products_count' => $store->available_products_count,
                'distance_km' => $hasLocation && $store->latitude !== null && $store->longitude !== null
                    ? $this->distanceInKilometers(
                        (float) $location['latitude'],
                        (float) $location['longitude'],
                        (float) $store->latitude,
                        (float) $store->longitude,
                    )
                    : null,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function publicProductData(Product $product, ?array $location = null): array
    {
        $store = $product->store;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'category' => $product->category->name,
            'vendor' => $store->name,
            'store_slug' => $store->slug,
            'price' => $product->price,
            'currency' => $product->currency,
            'stock' => $product->stock,
            'is_featured' => $product->is_featured,
            'image' => $product->image_url,
            'alt' => $product->name,
            'is_demo' => $product->is_demo,
            'city' => $store->city ?? '',
            'distance_km' => $location !== null && $store->latitude !== null && $store->longitude !== null
                ? $this->distanceInKilometers(
                    (float) $location['latitude'],
                    (float) $location['longitude'],
                    (float) $store->latitude,
                    (float) $store->longitude,
                )
                : null,
        ];
    }

    private function distanceInKilometers(float $fromLatitude, float $fromLongitude, float $toLatitude, float $toLongitude): float
    {
        $earthRadius = 6371;
        $latitudeDelta = deg2rad($toLatitude - $fromLatitude);
        $longitudeDelta = deg2rad($toLongitude - $fromLongitude);
        $distance = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($fromLatitude)) * cos(deg2rad($toLatitude))
            * sin($longitudeDelta / 2) ** 2;

        return $earthRadius * 2 * asin(min(1, sqrt($distance)));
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
                'is_featured' => false,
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
                'is_featured' => false,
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
                'is_featured' => false,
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
                'is_featured' => false,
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
                'is_featured' => false,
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
                'is_featured' => false,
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
                'is_featured' => false,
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
                'is_featured' => false,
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
            ->with(['category:id,name', 'store:id,name,slug,description,city,province,address,phone,latitude,longitude'])
            ->firstOrFail();

        return view('products.show', compact('product'));
    }
}
