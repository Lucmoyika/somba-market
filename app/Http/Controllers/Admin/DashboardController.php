<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\Vendor;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'vendorCount' => Vendor::count(),
            'pendingVendorCount' => Vendor::where('status', Vendor::STATUS_PENDING)->count(),
            'storeCount' => Store::count(),
            'pendingStoreCount' => Store::where('status', Store::STATUS_PENDING)->count(),
            'productCount' => Product::where('is_demo', false)->count(),
            'draftProductCount' => Product::where('is_demo', false)
                ->where('status', Product::STATUS_DRAFT)
                ->count(),
            'categoryCount' => Category::count(),
            'inactiveCategoryCount' => Category::where('is_active', false)->count(),
        ]);
    }
}
