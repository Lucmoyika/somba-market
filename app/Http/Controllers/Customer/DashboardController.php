<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $customerOrders = $request->user()->orders();
        $orderCount = (clone $customerOrders)->count();
        $openOrderCount = (clone $customerOrders)->where('status', Order::STATUS_PENDING)->count();
        $recentOrders = (clone $customerOrders)->latest()->take(5)->get();
        $vendor = $request->user()->vendor;

        return view('customer.dashboard', compact('openOrderCount', 'orderCount', 'recentOrders', 'vendor'));
    }
}