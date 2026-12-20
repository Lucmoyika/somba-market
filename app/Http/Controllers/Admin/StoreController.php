<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Support\PaginationSize;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;

class StoreController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([
                Store::STATUS_PENDING,
                Store::STATUS_ACTIVE,
                Store::STATUS_SUSPENDED,
            ])],
        ]);
        $search = trim($filters['search'] ?? '');

        $stores = Store::query()
            ->where('is_demo', false)
            ->with(['vendor.user:id,name,email', 'businessCategory:id,name,is_active,is_store_category'])
            ->withCount('products')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($storeQuery) use ($search): void {
                    $storeQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhere('province', 'like', "%{$search}%")
                        ->orWhereHas('vendor', function ($vendorQuery) use ($search): void {
                            $vendorQuery->where('name', 'like', "%{$search}%")
                                ->orWhereHas('user', function ($userQuery) use ($search): void {
                                    $userQuery->where('name', 'like', "%{$search}%")
                                        ->orWhere('email', 'like', "%{$search}%");
                                });
                        });
                });
            })
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'active' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->paginate(PaginationSize::fromRequest($request))
            ->withQueryString();

        return view('admin.stores.index', compact('stores', 'filters'));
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
