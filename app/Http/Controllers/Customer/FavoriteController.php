<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class FavoriteController extends Controller
{
    public function index(Request $request): View
    {
        $favorites = $request->user()
            ->favorites()
            ->with([
                'favoritable' => function (MorphTo $morphTo): void {
                    $morphTo->morphWith([
                        Product::class => ['store:id,name,slug'],
                        StoreService::class => ['store:id,name,slug,province'],
                    ]);
                },
            ])
            ->latest()
            ->paginate(24);

        return view('customer.favorites.index', compact('favorites'));
    }

    public function store(Request $request, string $type, string $slug): JsonResponse|RedirectResponse
    {
        $favoritable = $this->findPublicTarget($type, $slug);
        $request->user()->favorites()->firstOrCreate([
            'favoritable_type' => $favoritable::class,
            'favoritable_id' => $favoritable->getKey(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['saved' => true]);
        }

        return back()->with('success', __('Added to your favorites.'));
    }

    public function destroy(Request $request, string $type, string $slug): JsonResponse|RedirectResponse
    {
        $targetClass = $this->targetClass($type);
        $target = $targetClass::query()->where('slug', $slug)->firstOrFail();
        $request->user()
            ->favorites()
            ->where('favoritable_type', $targetClass)
            ->where('favoritable_id', $target->getKey())
            ->delete();

        if ($request->expectsJson()) {
            return response()->json(['saved' => false]);
        }

        return back()->with('success', __('Removed from your favorites.'));
    }

    private function findPublicTarget(string $type, string $slug): Product|Store|StoreService
    {
        $model = $this->targetClass($type);
        $query = $model::query()->where('slug', $slug);

        return match ($type) {
            'product' => $query->availableForPurchase()->firstOrFail(),
            'store' => $query
                ->where('status', Store::STATUS_ACTIVE)
                ->whereHas('vendor', fn ($vendorQuery) => $vendorQuery->where('status', \App\Models\Vendor::STATUS_ACTIVE))
                ->firstOrFail(),
            'service' => $query->availableForBooking()->firstOrFail(),
        };
    }

    /**
     * @return class-string<Product|Store|StoreService>
     */
    private function targetClass(string $type): string
    {
        return match ($type) {
            'product' => Product::class,
            'store' => Store::class,
            'service' => StoreService::class,
            default => abort(404),
        };
    }
}
