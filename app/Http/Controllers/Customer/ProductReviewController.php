<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductReviewController extends Controller
{
    public function store(Request $request, Order $order, Product $product): RedirectResponse
    {
        $order = $request->user()
            ->orders()
            ->whereKey($order->id)
            ->where('status', Order::STATUS_COMPLETED)
            ->firstOrFail();

        abort_unless($order->items()->where('product_id', $product->id)->exists(), 404);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['nullable', 'string', 'max:2000'],
        ]);

        ProductReview::query()->updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'product_id' => $product->id,
            ],
            [
                'order_id' => $order->id,
                'rating' => $validated['rating'],
                'body' => $validated['body'] ?? null,
            ],
        );

        return to_route('customer.orders.show', $order)
            ->with('success', __('Your verified product review has been saved.'));
    }
}
