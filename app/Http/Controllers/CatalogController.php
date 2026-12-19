<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreService;
use App\Models\Vendor;
use App\Services\DrcLocationResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;

class CatalogController extends Controller
{
    public function index(Request $request, DrcLocationResolver $locationResolver): View
    {
        $currencyOptions = $this->availableCurrencies();
        $filterValidator = Validator::make($request->query(), [
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'currency' => ['required_with:min_price,max_price', 'nullable', 'string', Rule::in($currencyOptions)],
            'in_stock' => ['sometimes', 'boolean'],
            'sort' => ['nullable', Rule::in(['relevance', 'price_asc', 'price_desc'])],
        ]);
        $filterValidator->after(function ($validator) use ($request): void {
            $minimum = $request->query('min_price');
            $maximum = $request->query('max_price');

            if (is_numeric($minimum) && is_numeric($maximum) && (float) $maximum < (float) $minimum) {
                $validator->errors()->add('max_price', __('The maximum price must be at least the minimum price.'));
            }
        });
        abort_if($filterValidator->fails(), 422, $filterValidator->errors()->first());
        $validatedFilters = $filterValidator->validated();
        $activeMinPrice = $validatedFilters['min_price'] ?? '';
        $activeMaxPrice = $validatedFilters['max_price'] ?? '';
        $activeCurrency = $validatedFilters['currency'] ?? '';
        $inStockOnly = $request->boolean('in_stock');
        $activeSort = $validatedFilters['sort'] ?? 'relevance';
        $cityOptions = Store::query()
            ->where('status', Store::STATUS_ACTIVE)
            ->where('is_demo', false)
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
        $detectedLocation = $hasLocation ? $locationResolver->resolve($location) : null;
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
                        ->orWhere('products.brand', 'like', $term)
                        ->orWhereHas('category', fn ($categoryQuery) => $categoryQuery->where('name', 'like', $term))
                        ->orWhereHas('store', fn ($storeQuery) => $storeQuery
                            ->where('name', 'like', $term)
                            ->orWhere('city', 'like', $term));
                });
            })
            ->when($activeCity !== '', fn ($query) => $query->whereHas(
                'store',
                fn ($storeQuery) => $storeQuery->where('city', $activeCity),
            ))
            ->when($activeMinPrice !== '', fn ($query) => $query->where('products.price', '>=', $activeMinPrice))
            ->when($activeMaxPrice !== '', fn ($query) => $query->where('products.price', '<=', $activeMaxPrice))
            ->when($activeCurrency !== '', fn ($query) => $query->where('products.currency', $activeCurrency))
            ->when($inStockOnly, fn ($query) => $query->where('products.stock', '>', 0))
            ->when(is_string($request->query('category')) && $request->query('category') !== '', fn ($query) => $query->whereHas(
                'category',
                fn ($categoryQuery) => $categoryQuery->where('slug', $request->query('category'))->where('is_active', true),
            ));

        $activeFilters = [
            'min_price' => $activeMinPrice,
            'max_price' => $activeMaxPrice,
            'currency' => $activeCurrency,
            'in_stock' => $inStockOnly,
            'sort' => $activeSort,
        ];
        $favoriteSlugs = [];

        if ($request->user()?->hasRole('customer')) {
            $favoriteSlugs = $request->user()->favorites()
                ->where('favoritable_type', Product::class)
                ->join('products as favorite_products', 'favorites.favoritable_id', '=', 'favorite_products.id')
                ->pluck('favorite_products.slug')
                ->all();
        }

        if ($activeSort === 'price_asc' || $activeSort === 'price_desc') {
            $productQuery
                ->orderByDesc('products.is_featured')
                ->orderBy('products.price', $activeSort === 'price_asc' ? 'asc' : 'desc')
                ->orderByDesc('products.id');
        } elseif ($hasLocation) {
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
                ->orderByDesc('products.id');
        } else {
            $productQuery
                ->orderByDesc('is_featured')
                ->latest('products.created_at')
                ->orderByDesc('products.id');
        }

        $productPaginator = $productQuery->paginate(24)->withQueryString();
        $products = $productPaginator->getCollection()
            ->map(fn (Product $product) => $this->publicProductData(
                $product,
                $hasLocation ? $location : null,
            ))
            ->values()
            ->all();

        $hasActiveFilters = $activeCity !== ''
            || $hasLocation
            || $activeSearch !== ''
            || $activeMinPrice !== ''
            || $activeMaxPrice !== ''
            || $activeCurrency !== ''
            || $inStockOnly
            || $activeSort !== 'relevance'
            || $productPaginator->currentPage() > 1
            || (is_string($request->query('category')) && $request->query('category') !== '');

        if ($products === [] && ! $hasActiveFilters && app()->environment(['local', 'testing'])) {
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
        $featuredServices = StoreService::query()
            ->availableForBooking()
            ->with(['category:id,name,slug', 'store:id,name,slug,city,province'])
            ->when($detectedLocation !== null, fn ($query) => $query->whereHas(
                'store',
                fn ($storeQuery) => $storeQuery->where('province', $detectedLocation['province']),
            ))
            ->orderByDesc('is_featured')
            ->latest('store_services.created_at')
            ->limit(4)
            ->get();
        $showingNationalServices = false;

        if ($featuredServices->isEmpty() && $detectedLocation !== null) {
            $featuredServices = StoreService::query()
                ->availableForBooking()
                ->with(['category:id,name,slug', 'store:id,name,slug,city,province'])
                ->orderByDesc('is_featured')
                ->latest('store_services.created_at')
                ->limit(4)
                ->get();
            $showingNationalServices = $featuredServices->isNotEmpty();
        }

        $hasDemoProducts = collect($products)->contains('is_demo', true);

        return view('welcome', compact(
            'activeFilters',
            'activeSearch',
            'activeCategory',
            'activeCategorySlug',
            'activeCity',
            'categories',
            'categoryCards',
            'categorySlugs',
            'cityOptions',
            'currencyOptions',
            'detectedLocation',
            'featuredProducts',
            'featuredServices',
            'favoriteSlugs',
            'hasLocation',
            'hasDemoProducts',
            'navigationCategories',
            'nearbyStores',
            'products',
            'productPaginator',
            'regularProducts',
            'showingNationalServices',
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
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'currency' => ['required_with:min_price,max_price', 'nullable', 'string', Rule::in($this->availableCurrencies())],
            'in_stock' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['relevance', 'price_asc', 'price_desc'])],
        ]);

        $location = [
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
        ];
        $request->session()->put('catalog_location', $location);
        $request->session()->put('service_location', $location);

        return redirect()->route('home', array_filter([
            'category' => $validated['category'] ?? null,
            'city' => $validated['city'] ?? null,
            'q' => $validated['q'] ?? null,
            'min_price' => $validated['min_price'] ?? null,
            'max_price' => $validated['max_price'] ?? null,
            'currency' => $validated['currency'] ?? null,
            'in_stock' => $validated['in_stock'] ?? null,
            'sort' => $validated['sort'] ?? null,
        ], fn ($value) => $value !== null && $value !== ''));
    }

    public function clearLocation(Request $request): RedirectResponse
    {
        $request->session()->forget('catalog_location');
        $request->session()->forget('service_location');
        $validated = $request->validate([
            'city' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:120'],
            'q' => ['nullable', 'string', 'max:120'],
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'currency' => ['required_with:min_price,max_price', 'nullable', 'string', Rule::in($this->availableCurrencies())],
            'in_stock' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['relevance', 'price_asc', 'price_desc'])],
        ]);

        return redirect()->route('home', array_filter([
            'category' => $validated['category'] ?? null,
            'city' => $validated['city'] ?? null,
            'q' => $validated['q'] ?? null,
            'min_price' => $validated['min_price'] ?? null,
            'max_price' => $validated['max_price'] ?? null,
            'currency' => $validated['currency'] ?? null,
            'in_stock' => $validated['in_stock'] ?? null,
            'sort' => $validated['sort'] ?? null,
        ], fn ($value) => $value !== null && $value !== ''));
    }

    public function showStore(Request $request, string $slug): View
    {
        $store = Store::query()
            ->where('slug', $slug)
            ->where('status', Store::STATUS_ACTIVE)
            ->where('is_demo', false)
            ->whereHas('vendor', fn ($query) => $query
                ->where('status', Vendor::STATUS_ACTIVE)
                ->where('is_demo', false))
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
        $favoriteSlugs = [];
        $isStoreFavorite = false;

        if ($request->user()?->hasRole('customer')) {
            $favorites = $request->user()->favorites();
            $favoriteSlugs = (clone $favorites)
                ->where('favoritable_type', Product::class)
                ->join('products as favorite_products', 'favorites.favoritable_id', '=', 'favorite_products.id')
                ->pluck('favorite_products.slug')
                ->all();
            $isStoreFavorite = (clone $favorites)
                ->where('favoritable_type', Store::class)
                ->where('favoritable_id', $store->id)
                ->exists();
        }

        return view('stores.show', compact('favoriteSlugs', 'isStoreFavorite', 'products', 'store', 'storeImage'));
    }

    /**
     * @return array<int, string>
     */
    private function availableCurrencies(): array
    {
        return Product::query()
            ->availableForPurchase()
            ->distinct()
            ->orderBy('currency')
            ->pluck('currency')
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function nearbyStores(string $city, ?array $location): array
    {
        $hasLocation = $location !== null;
        $query = Store::query()
            ->where('stores.status', Store::STATUS_ACTIVE)
            ->where('stores.is_demo', false)
            ->whereHas('vendor', fn ($vendorQuery) => $vendorQuery
                ->where('status', Vendor::STATUS_ACTIVE)
                ->where('is_demo', false))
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

    public function show(Request $request, string $slug): View
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->availableForPurchase()
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->with(['category:id,name', 'store:id,name,slug,description,city,province,address,phone,latitude,longitude'])
            ->firstOrFail();
        $images = collect([$product->image_url])
            ->merge($product->gallery_images ?? [])
            ->filter(fn ($image) => is_string($image) && $image !== '')
            ->unique()
            ->values();

        $isFavorite = $request->user()?->hasRole('customer')
            ? $request->user()->favorites()
                ->where('favoritable_type', Product::class)
                ->where('favoritable_id', $product->id)
                ->exists()
            : false;
        $reviews = $product->reviews()
            ->latest()
            ->paginate(5)
            ->withQueryString();

        return view('products.show', compact('images', 'isFavorite', 'product', 'reviews'));
    }
}
