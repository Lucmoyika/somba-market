<?php

namespace App\Http\Controllers\Customer;

use App\Actions\Orders\CancelCustomerOrder;
use App\Events\OrderStatusUpdated;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ProductReview;
use App\Support\PaginationSize;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $customerOrders = $request->user()->orders();
        $placedOrderIds = $request->session()->get('placed_order_ids', []);
        $placedOrders = is_array($placedOrderIds)
            ? (clone $customerOrders)->whereKey($placedOrderIds)->latest()->get()
            : collect();
        $orders = $customerOrders
            ->with('store')
            ->latest()
            ->paginate(PaginationSize::fromRequest($request))
            ->withQueryString();

        return view('customer.orders.index', compact('orders', 'placedOrders'));
    }

    public function show(Request $request, Order $order): View
    {
        $order = $request->user()
            ->orders()
            ->with(['items', 'latestPayment'])
            ->whereKey($order->id)
            ->firstOrFail();
        $reviews = ProductReview::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('product_id', $order->items->pluck('product_id')->filter())
            ->get()
            ->keyBy('product_id');

        return view('customer.orders.show', compact('order', 'reviews'));
    }

    public function cancel(Request $request, Order $order, CancelCustomerOrder $cancelCustomerOrder): RedirectResponse
    {
        $order = $request->user()
            ->orders()
            ->whereKey($order->id)
            ->firstOrFail();

        $cancelCustomerOrder->execute($order);

        return to_route('customer.orders.show', $order)
            ->with('success', __('Order cancelled and reserved stock returned.'));
    }

    public function confirmReceipt(Request $request, Order $order): RedirectResponse
    {
        DB::transaction(function () use ($request, $order): void {
            $lockedOrder = $request->user()
                ->orders()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedOrder->canBeConfirmedByCustomer()) {
                throw ValidationException::withMessages([
                    'order' => __('Confirm receipt only after the order is ready for pickup or has been delivered.'),
                ]);
            }

            $deliverySnapshot = null;
            if ($lockedOrder->delivery_method === 'delivery') {
                if ($lockedOrder->assigned_delivery_user_id === null || $lockedOrder->delivery_fee === null) {
                    throw ValidationException::withMessages([
                        'order' => __('A delivery person and confirmed delivery fee are required to validate this delivery.'),
                    ]);
                }

                $deliverySnapshot = $lockedOrder->latestFinancialSnapshot()->first();
                if ($deliverySnapshot === null || $deliverySnapshot->delivery_fee === null) {
                    throw ValidationException::withMessages([
                        'order' => __('A confirmed delivery fee snapshot is required to validate this delivery.'),
                    ]);
                }
            }

            $lockedOrder->update(['status' => Order::STATUS_COMPLETED]);

            if ($deliverySnapshot !== null) {
                $lockedOrder->deliveryFeeEarning()->firstOrCreate(
                    [],
                    [
                        'delivery_user_id' => $lockedOrder->assigned_delivery_user_id,
                        'validated_by' => $request->user()->id,
                        'amount' => $deliverySnapshot->delivery_fee,
                        'currency' => $deliverySnapshot->currency,
                        'validated_at' => now(),
                    ],
                );
            }
        });

        OrderStatusUpdated::dispatch($order->fresh());

        return to_route('customer.orders.show', $order)
            ->with('success', __('You confirmed that you received this order.'));
    }
}
