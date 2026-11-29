<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class StoreController extends Controller
{
    public function index(): View
    {
        $stores = Store::query()
            ->with('vendor.user:id,name,email')
            ->withCount('products')
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'active' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->paginate(15);

        return view('admin.stores.index', compact('stores'));
    }

    public function activate(Store $store): RedirectResponse
    {
        if (! $store->vendor->isActive()) {
            return back()->withErrors([
                'store' => __('Activez d’abord le compte du commerçant avant sa boutique.'),
            ]);
        }

        $store->update(['status' => Store::STATUS_ACTIVE]);

        return back()->with('success', __('La boutique a été activée.'));
    }

    public function suspend(Store $store): RedirectResponse
    {
        $store->update(['status' => Store::STATUS_SUSPENDED]);

        return back()->with('success', __('La boutique a été suspendue.'));
    }
}
