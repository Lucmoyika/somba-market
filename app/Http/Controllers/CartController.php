<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CartService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function index(Request $request, CartService $cartService): View
    {
        $items = $cartService->items($request->session()->get('cart', []));
        $groups = $items->groupBy(fn (array $item) => $item['product']?->store_id ?? 'unavailable');

        return view('cart.index', [
            'groups' => $groups,
            'canCheckout' => $cartService->canCheckout($items),
        ]);
    }

    public function store(Request $request, int $productId): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['sometimes', 'required', 'integer', 'min:1'],
            'buy_now' => ['sometimes', 'boolean'],
        ], [
            'quantity.integer' => __('Enter a valid quantity.'),
            'quantity.min' => __('Enter a quantity of at least one.'),
            'quantity.required' => __('Enter a valid quantity.'),
        ]);
        $quantity = (int) ($validated['quantity'] ?? 1);
        $purchasableProduct = Product::query()
            ->availableForPurchase()
            ->whereKey($productId)
            ->firstOrFail();
        $cart = $request->session()->get('cart', []);
        $newQuantity = ((int) ($cart[$productId] ?? 0)) + $quantity;

        if ($newQuantity > $purchasableProduct->stock) {
            throw ValidationException::withMessages([
                'quantity' => __('Only :available of :product are currently available.', [
                    'available' => $purchasableProduct->stock,
                    'product' => $purchasableProduct->name,
                ]),
            ]);
        }

        $cart[$productId] = $newQuantity;
        $request->session()->put('cart', $cart);

        if ($request->boolean('buy_now')) {
            return to_route('customer.checkout.create');
        }

        return to_route('cart.index')->with('success', __('Product added to your cart.'));
    }

    public function update(Request $request, int $productId): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ], [
            'quantity.integer' => __('Enter a valid quantity.'),
            'quantity.min' => __('Enter a quantity of at least one.'),
            'quantity.required' => __('Enter a valid quantity.'),
        ]);
        $purchasableProduct = Product::query()
            ->availableForPurchase()
            ->whereKey($productId)
            ->firstOrFail();
        $quantity = (int) $validated['quantity'];

        if ($quantity > $purchasableProduct->stock) {
            throw ValidationException::withMessages([
                'quantity' => __('Only :available of :product are currently available.', [
                    'available' => $purchasableProduct->stock,
                    'product' => $purchasableProduct->name,
                ]),
            ]);
        }

        $cart = $request->session()->get('cart', []);
        $cart[$productId] = $quantity;
        $request->session()->put('cart', $cart);

        return to_route('cart.index')->with('success', __('Cart updated.'));
    }

    public function destroy(Request $request, int $productId): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        unset($cart[$productId]);

        if ($cart === []) {
            $request->session()->forget('cart');
        } else {
            $request->session()->put('cart', $cart);
        }

        return to_route('cart.index')->with('success', __('Product removed from your cart.'));
    }
}
