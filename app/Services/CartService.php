<?php

namespace App\Services;

use App\Models\Product;
use App\Support\Money;
use Illuminate\Support\Collection;

class CartService
{
    /**
     * @param  array<int|string, int|string>  $quantities
     * @return Collection<int, array{product_id: int, product: Product|null, quantity: int, purchasable: bool, available: bool, line_total: string|null}>
     */
    public function items(array $quantities): Collection
    {
        if ($quantities === []) {
            return collect();
        }

        $productIds = array_map('intval', array_keys($quantities));
        $products = Product::query()
            ->whereKey($productIds)
            ->with('store')
            ->get()
            ->keyBy('id');
        $purchasableIds = Product::query()
            ->availableForPurchase()
            ->whereKey($productIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return collect($quantities)->map(function ($quantity, $productId) use ($products, $purchasableIds): array {
            $product = $products->get((int) $productId);
            $quantity = (int) $quantity;
            $purchasable = $product !== null && in_array((int) $productId, $purchasableIds, true);

            return [
                'product_id' => (int) $productId,
                'product' => $product,
                'quantity' => $quantity,
                'purchasable' => $purchasable,
                'available' => $purchasable
                    && $quantity > 0
                    && $product->stock >= $quantity,
                'line_total' => $product !== null && $quantity > 0
                    ? Money::multiply($product->price, $quantity)
                    : null,
            ];
        })->values();
    }

    /**
     * @param  Collection<int, array{product_id: int, product: Product|null, quantity: int, purchasable: bool, available: bool, line_total: string|null}>  $items
     */
    public function canCheckout(Collection $items): bool
    {
        if ($items->isEmpty() || $items->contains(fn (array $item) => ! $item['available'] || $item['line_total'] === null)) {
            return false;
        }

        return $items
            ->groupBy(fn (array $item) => $item['product']->store_id)
            ->every(fn (Collection $storeItems) => $storeItems->pluck('product.currency')->unique()->count() === 1
                && Money::sum($storeItems->pluck('line_total')->all()) !== null);
    }
}
