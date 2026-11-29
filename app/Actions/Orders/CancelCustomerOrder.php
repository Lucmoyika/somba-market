<?php

namespace App\Actions\Orders;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelCustomerOrder
{
    public function execute(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedOrder->canBeCancelledByCustomer()) {
                throw ValidationException::withMessages([
                    'order' => __('This order can no longer be cancelled.'),
                ]);
            }

            foreach ($lockedOrder->items()->whereNotNull('product_id')->get() as $item) {
                $product = Product::query()
                    ->whereKey($item->product_id)
                    ->lockForUpdate()
                    ->first();

                $product?->increment('stock', $item->quantity);
            }

            $lockedOrder->update(['status' => Order::STATUS_CANCELLED]);

            return $lockedOrder;
        });
    }
}
