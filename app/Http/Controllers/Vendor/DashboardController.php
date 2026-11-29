<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $vendor = $request->user()->vendor;
        $stores = $vendor?->stores()->withCount('products')->latest()->get() ?? collect();
        $productQuery = Product::query()
            ->where('is_demo', false)
            ->whereHas('store', fn ($query) => $query->where('vendor_id', $vendor?->id));

        return view('vendor.dashboard', [
            'vendor' => $vendor,
            'stores' => $stores,
            'storeCount' => $stores->count(),
            'pendingStoreCount' => $stores->where('status', Store::STATUS_PENDING)->count(),
            'productCount' => (clone $productQuery)->count(),
            'draftProductCount' => (clone $productQuery)->where('status', Product::STATUS_DRAFT)->count(),
        ]);
    }
}
