<?php

namespace App\Http\Controllers\Vendor;

use App\Events\OrderStatusUpdated;
use App\Financial\OrderFinancialSnapshotService;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::query()
            ->whereHas('store.vendor', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with(['items', 'assignedDeliveryUser:id,name'])
            ->latest()
            ->paginate(12)
            ->withQueryString();
        $deliveryUsers = User::role('delivery')->orderBy('name')->get(['id', 'name']);

        return view('vendor.orders.index', compact('deliveryUsers', 'orders'));
    }

    public function updateStatus(
        Request $request,
        Order $order,
        OrderFinancialSnapshotService $financialSnapshots,
    ): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:confirmed,preparing,ready_for_pickup'],
            'delivery_fee' => ['nullable', 'numeric', 'min:0', 'max:999999999', 'decimal:0,2'],
        ]);

        DB::transaction(function () use ($request, $order, $validated, $financialSnapshots): void {
            $order = Order::query()
                ->whereKey($order->id)
                ->whereHas('store.vendor', fn ($query) => $query->where('user_id', $request->user()->id))
                ->lockForUpdate()
                ->firstOrFail();

            $allowedTransitions = [
                Order::STATUS_PENDING => Order::STATUS_CONFIRMED,
                Order::STATUS_CONFIRMED => Order::STATUS_PREPARING,
                Order::STATUS_PREPARING => Order::STATUS_READY_FOR_PICKUP,
            ];

            if (($allowedTransitions[$order->status] ?? null) !== $validated['status']) {
                throw ValidationException::withMessages([
                    'order' => __('This order cannot move to the requested status.'),
                ]);
            }

            $attributes = ['status' => $validated['status']];

            if ($validated['status'] === Order::STATUS_CONFIRMED) {
                if ($order->payments()->exists()) {
                    throw ValidationException::withMessages([
                        'delivery_fee' => __('The delivery fee cannot be changed after a payment attempt has started.'),
                    ]);
                }

                $deliveryFee = $order->delivery_method === 'pickup'
                    ? '0.00'
                    : (string) ($validated['delivery_fee'] ?? '');

                if ($order->delivery_method === 'delivery' && $deliveryFee === '') {
                    throw ValidationException::withMessages([
                        'delivery_fee' => __('Enter the delivery fee before confirming this order.'),
                    ]);
                }

                $total = Money::sum([$order->subtotal, $deliveryFee]);

                if ($total === null) {
                    throw ValidationException::withMessages([
                        'delivery_fee' => __('The order total is too large to process.'),
                    ]);
                }

                $attributes['delivery_fee'] = $deliveryFee;
                $attributes['total'] = $total;
            }

            $order->update($attributes);

            if ($validated['status'] === Order::STATUS_CONFIRMED) {
                $financialSnapshots->record(
                    $order,
                    $order->delivery_fee,
                    $order->total,
                );
            }
        });

        OrderStatusUpdated::dispatch($order->fresh());

        return to_route('vendor.orders.index')->with('success', __('Order status updated.'));
    }

    public function assignDeliveryUser(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'delivery_user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $deliveryUser = User::role('delivery')->findOrFail($validated['delivery_user_id']);
        DB::transaction(function () use ($request, $order, $deliveryUser): void {
            $order = Order::query()
                ->whereKey($order->id)
                ->whereHas('store.vendor', fn ($query) => $query->where('user_id', $request->user()->id))
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless(
                $order->delivery_method === 'delivery'
                    && in_array($order->status, [
                        Order::STATUS_CONFIRMED,
                        Order::STATUS_PREPARING,
                        Order::STATUS_READY_FOR_PICKUP,
                    ], true),
                409,
            );

            $order->update(['assigned_delivery_user_id' => $deliveryUser->id]);
        });

        return to_route('vendor.orders.index')->with('success', __('Delivery person assigned to the order.'));
    }
}
