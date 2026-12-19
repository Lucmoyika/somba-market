<?php

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $orders = $request->user()->assignedDeliveryOrders()
            ->with(['store:id,name', 'customer:id,name'])
            ->whereIn('status', [
                Order::STATUS_READY_FOR_PICKUP,
                Order::STATUS_OUT_FOR_DELIVERY,
            ])
            ->latest()
            ->take(5)
            ->get();

        return view('delivery.dashboard', compact('orders'));
    }
}