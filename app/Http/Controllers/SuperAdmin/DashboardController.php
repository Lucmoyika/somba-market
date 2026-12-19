<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('super-admin.dashboard', [
            'adminCount' => User::role('admin')->count(),
            'vendorCount' => Vendor::where('is_demo', false)->count(),
            'pendingStoreCount' => Store::where('is_demo', false)->where('status', Store::STATUS_PENDING)->count(),
            'pendingProductCount' => Product::where('is_demo', false)
                ->where('status', Product::STATUS_DRAFT)
                ->count(),
        ]);
    }
}
