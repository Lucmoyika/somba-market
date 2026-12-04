<?php

namespace App\Http\Controllers;

use App\Models\StoreService;
use App\Models\ServiceCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $provinceOptions = StoreService::query()
            ->availableForBooking()
            ->join('stores as province_stores', 'province_stores.id', '=', 'store_services.store_id')
            ->whereNotNull('province_stores.province')
            ->where('province_stores.province', '<>', '')
            ->select('province_stores.province')
            ->distinct()
            ->orderBy('province_stores.province')
            ->pluck('province_stores.province')
            ->all();

        $location = $request->session()->get('service_location')
            ?? $request->session()->get('catalog_location');
        $detectedProvince = is_array($location)
            ? $this->nearestProvince($location)
            : null;
        $requestedProvince = $request->query('province');
        $activeProvince = is_string($requestedProvince) && in_array($requestedProvince, $provinceOptions, true)
            ? $requestedProvince
            : $detectedProvince;

        $requestedCategory = $request->query('category');
        $categoryId = is_string($requestedCategory)
            ? ServiceCategory::query()->active()->where('slug', $requestedCategory)->value('id')
            : null;
        $requestedMode = $request->query('mode');
        $activeMode = is_string($requestedMode) && in_array($requestedMode, ['quote', 'direct'], true)
            ? $requestedMode
            : '';
        $requestedSearch = $request->query('q');
        $activeSearch = is_string($requestedSearch) ? mb_substr(trim($requestedSearch), 0, 120) : '';

        $categoryQuery = ServiceCategory::query()
            ->active()
            ->whereNotNull('parent_id')
            ->whereHas('services', function ($query) use ($activeProvince) {
                $query->availableForBooking()
                    ->when($activeProvince !== null, fn ($serviceQuery) => $serviceQuery->whereHas(
                        'store',
                        fn ($storeQuery) => $storeQuery->where('province', $activeProvince),
                    ));
            });
        $categories = $categoryQuery->with('parent:id,name')->orderBy('name')->get(['id', 'parent_id', 'name', 'slug']);

        $services = StoreService::query()
            ->availableForBooking()
            ->with([
                'category:id,parent_id,name,slug',
                'store:id,name,slug,city,province,latitude,longitude',
            ])
            ->when($activeProvince !== null, fn ($query) => $query->whereHas(
                'store',
                fn ($storeQuery) => $storeQuery->where('province', $activeProvince),
            ))
            ->when($categoryId !== null, fn ($query) => $query->where('category_id', $categoryId))
            ->when($activeMode !== '', fn ($query) => $query->whereIn('booking_mode', [$activeMode, 'both']))
            ->when($activeSearch !== '', function ($query) use ($activeSearch) {
                $term = '%'.$activeSearch.'%';
                $query->where(function ($searchQuery) use ($term) {
                    $searchQuery
                        ->where('store_services.name', 'like', $term)
                        ->orWhere('store_services.description', 'like', $term)
                        ->orWhereHas('category', fn ($categoryQuery) => $categoryQuery->where('name', 'like', $term))
                        ->orWhereHas('store', fn ($storeQuery) => $storeQuery
                            ->where('name', 'like', $term)
                            ->orWhere('city', 'like', $term));
                });
            })
            ->orderByDesc('is_featured')
            ->latest('store_services.created_at')
            ->orderByDesc('store_services.id')
            ->paginate(12)
            ->withQueryString();
        $favoriteServiceIds = [];

        if ($request->user()?->hasRole('customer')) {
            $serviceIds = $services->getCollection()->modelKeys();
            $favoriteServiceIds = $request->user()->favorites()
                ->where('favoritable_type', StoreService::class)
                ->whereIn('favoritable_id', $serviceIds)
                ->pluck('favoritable_id')
                ->all();
        }

        return view('services.index', compact(
            'activeMode',
            'activeProvince',
            'activeSearch',
            'categories',
            'detectedProvince',
            'favoriteServiceIds',
            'provinceOptions',
            'services',
        ));
    }

    public function storeLocation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:120'],
            'mode' => ['nullable', 'in:quote,direct'],
        ]);

        $request->session()->put('service_location', [
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
        ]);

        return redirect()->route('services.index', array_filter([
            'q' => $validated['q'] ?? null,
            'category' => $validated['category'] ?? null,
            'mode' => $validated['mode'] ?? null,
        ], fn ($value) => $value !== null && $value !== ''));
    }

    public function show(Request $request, StoreService $service): View
    {
        abort_unless(StoreService::query()
            ->availableForBooking()
            ->whereKey($service->id)
            ->exists(), 404);

        $service->load([
            'category:id,parent_id,name,slug',
            'store:id,name,slug,city,province,address,phone,latitude,longitude',
        ]);
        $isFavorite = $request->user()?->hasRole('customer')
            ? $request->user()->favorites()
                ->where('favoritable_type', StoreService::class)
                ->where('favoritable_id', $service->id)
                ->exists()
            : false;

        return view('services.show', compact('isFavorite', 'service'));
    }

    /**
     * Infer the visitor's province from the nearest active provider with coordinates.
     * Coordinates remain in the local session and are never sent to a geocoding service.
     */
    private function nearestProvince(array $location): ?string
    {
        if (! isset($location['latitude'], $location['longitude'])) {
            return null;
        }

        $latitude = (float) $location['latitude'];
        $longitude = (float) $location['longitude'];
        $longitudeScaleSquared = cos(deg2rad($latitude)) ** 2;
        $nearestStore = StoreService::query()
            ->availableForBooking()
            ->join('stores as nearby_service_stores', 'nearby_service_stores.id', '=', 'store_services.store_id')
            ->whereNotNull('nearby_service_stores.province')
            ->whereNotNull('nearby_service_stores.latitude')
            ->whereNotNull('nearby_service_stores.longitude')
            ->select([
                'nearby_service_stores.province',
                'nearby_service_stores.latitude',
                'nearby_service_stores.longitude',
            ])
            ->selectRaw(
                '((nearby_service_stores.latitude - ?) * (nearby_service_stores.latitude - ?) + (nearby_service_stores.longitude - ?) * (nearby_service_stores.longitude - ?) * ?) as location_distance',
                [$latitude, $latitude, $longitude, $longitude, $longitudeScaleSquared],
            )
            ->orderBy('location_distance')
            ->first();

        if ($nearestStore === null || $this->distanceInKilometers(
            $latitude,
            $longitude,
            (float) $nearestStore->latitude,
            (float) $nearestStore->longitude,
        ) > 150) {
            return null;
        }

        return $nearestStore->province;
    }

    private function distanceInKilometers(float $fromLatitude, float $fromLongitude, float $toLatitude, float $toLongitude): float
    {
        $latitudeDelta = deg2rad($toLatitude - $fromLatitude);
        $longitudeDelta = deg2rad($toLongitude - $fromLongitude);
        $distance = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($fromLatitude)) * cos(deg2rad($toLatitude))
            * sin($longitudeDelta / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($distance)));
    }
}
