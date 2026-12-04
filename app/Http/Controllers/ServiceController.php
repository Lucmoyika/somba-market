<?php

namespace App\Http\Controllers;

use App\Models\StoreService;
use App\Models\ServiceCategory;
use App\Services\DrcLocationResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request, DrcLocationResolver $locationResolver): View
    {
        $location = $request->session()->get('service_location')
            ?? $request->session()->get('catalog_location');
        $hasLocation = is_array($location)
            && isset($location['latitude'], $location['longitude']);
        $detectedLocation = $hasLocation ? $locationResolver->resolve($location) : null;
        $detectedProvince = $detectedLocation['province'] ?? null;
        $requestedProvince = $request->query('province');
        $activeProvince = is_string($requestedProvince) && mb_strlen($requestedProvince) <= 120
            ? trim($requestedProvince)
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
            'detectedLocation',
            'detectedProvince',
            'favoriteServiceIds',
            'hasLocation',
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

        $location = [
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
        ];
        $request->session()->put('service_location', $location);
        $request->session()->put('catalog_location', $location);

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

}
