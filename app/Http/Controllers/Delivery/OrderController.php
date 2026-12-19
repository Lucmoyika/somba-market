<?php

namespace App\Http\Controllers\Delivery;

use App\Events\OrderStatusUpdated;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()->assignedDeliveryOrders()
            ->with(['items', 'store'])
            ->whereIn('status', [
                Order::STATUS_READY_FOR_PICKUP,
                Order::STATUS_OUT_FOR_DELIVERY,
                Order::STATUS_DELIVERED,
            ])
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('delivery.orders.index', compact('orders'));
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:out_for_delivery,delivered'],
        ]);

        DB::transaction(function () use ($request, $order, $validated): void {
            $order = $request->user()->assignedDeliveryOrders()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $allowedTransitions = [
                Order::STATUS_READY_FOR_PICKUP => Order::STATUS_OUT_FOR_DELIVERY,
                Order::STATUS_OUT_FOR_DELIVERY => Order::STATUS_DELIVERED,
            ];

            if ($order->delivery_method !== 'delivery'
                || ($allowedTransitions[$order->status] ?? null) !== $validated['status']) {
                throw ValidationException::withMessages([
                    'order' => __('This delivery cannot move to the requested status.'),
                ]);
            }

            $order->update(['status' => $validated['status']]);
        });

        OrderStatusUpdated::dispatch($order->fresh());

        return to_route('delivery.orders.index')->with('success', __('Delivery status updated.'));
    }
}
