<?php

namespace App\Http\Controllers;

use App\Actions\Orders\PlaceStoreOrders;
use App\Services\CartService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function create(Request $request, CartService $cartService): View|RedirectResponse
    {
        $items = $cartService->items($request->session()->get('cart', []));

        if (! $cartService->canCheckout($items)) {
            return to_route('cart.index')->withErrors([
                'cart' => __('Review your cart before checking out.'),
            ]);
        }

        return view('checkout.create', [
            'groups' => $items->groupBy(fn (array $item) => $item['product']->store_id),
        ]);
    }

    public function store(Request $request, PlaceStoreOrders $placeStoreOrders): RedirectResponse
    {
        $customerDetails = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'delivery_address' => ['required', 'string', 'max:2000'],
        ], [
            'customer_name.required' => __('Enter the recipient name.'),
            'customer_phone.required' => __('Enter a phone number for delivery.'),
            'delivery_address.required' => __('Enter the delivery address.'),
        ]);

        $orders = $placeStoreOrders->execute(
            $request->user(),
            $request->session()->get('cart', []),
            $customerDetails,
        );
        $request->session()->forget('cart');

        return to_route('customer.orders.index')
            ->with('success', __('Your orders have been placed.'))
            ->with('placed_order_ids', $orders->pluck('id')->all());
    }
}
