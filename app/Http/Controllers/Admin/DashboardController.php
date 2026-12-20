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
        $vendorStats = Vendor::query()
            ->where('is_demo', false)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS pending', [Vendor::STATUS_PENDING])
            ->first();
        $storeStats = Store::query()
            ->where('is_demo', false)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS pending', [Store::STATUS_PENDING])
            ->first();
        $productStats = Product::query()
            ->where('is_demo', false)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS drafts', [Product::STATUS_DRAFT])
            ->first();
        $categoryStats = Category::query()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_active = ? THEN 1 ELSE 0 END), 0) AS inactive', [false])
            ->selectRaw('COALESCE(SUM(CASE WHEN is_active = ? AND is_store_category = ? THEN 1 ELSE 0 END), 0) AS active_store_categories', [true, true])
            ->first();

        return view('admin.dashboard', [
            'vendorCount' => (int) $vendorStats->total,
            'pendingVendorCount' => (int) $vendorStats->pending,
            'storeCount' => (int) $storeStats->total,
            'pendingStoreCount' => (int) $storeStats->pending,
            'productCount' => (int) $productStats->total,
            'draftProductCount' => (int) $productStats->drafts,
            'categoryCount' => (int) $categoryStats->total,
            'inactiveCategoryCount' => (int) $categoryStats->inactive,
            'activeStoreCategoryCount' => (int) $categoryStats->active_store_categories,
        ]);
    }
}
