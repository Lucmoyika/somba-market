<?php

namespace App\Http\Controllers\Customer;

use App\Actions\Orders\CancelCustomerOrder;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\PaginationSize;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()
            ->orders()
            ->with('store')
            ->latest()
            ->paginate(PaginationSize::fromRequest($request))
            ->withQueryString();

        return view('customer.orders.index', compact('orders'));
    }

    public function show(Request $request, Order $order): View
    {
        $order = $request->user()
            ->orders()
            ->with('items')
            ->whereKey($order->id)
            ->firstOrFail();

        return view('customer.orders.show', compact('order'));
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
}
