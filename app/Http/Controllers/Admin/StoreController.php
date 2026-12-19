<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Support\PaginationSize;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

class StoreController extends Controller
{
    public function index(Request $request): View
    {
        $stores = Store::query()
            ->where('is_demo', false)
            ->with(['vendor.user:id,name,email', 'businessCategory:id,name,is_active,is_store_category'])
            ->withCount('products')
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'active' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->paginate(PaginationSize::fromRequest($request))
            ->withQueryString();

        return view('admin.stores.index', compact('stores'));
    }

    public function activate(Store $store): RedirectResponse
    {
        if ($store->is_demo) {
            return back()->withErrors(['store' => __('Demo stores cannot be moderated as live stores.')]);
        }

        if (! $store->vendor->isActive()) {
            return back()->withErrors([
                'store' => __('Activez d’abord le compte du commerçant avant sa boutique.'),
            ]);
        }

        if (! $store->businessCategory?->is_active || ! $store->businessCategory->is_store_category
            || blank($store->province) || blank($store->city)
            || blank($store->commune) || blank($store->neighborhood)) {
            return back()->withErrors([
                'store' => __('A store needs an active business category and complete commercial location before approval.'),
            ]);
        }

        $store->update(['status' => Store::STATUS_ACTIVE]);

        return back()->with('success', __('La boutique a été activée.'));
    }

    public function suspend(Store $store): RedirectResponse
    {
        if ($store->is_demo) {
            return back()->withErrors(['store' => __('Demo stores cannot be moderated as live stores.')]);
        }

        $store->update(['status' => Store::STATUS_SUSPENDED]);

        return back()->with('success', __('La boutique a été suspendue.'));
    }
}
