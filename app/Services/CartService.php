<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class CartService
{
    private const SESSION_OWNER_KEY = 'cart_user_id';

    public function synchronizeCustomerCart(Request $request): void
    {
        $user = $request->user();
        $sessionOwnerId = $request->session()->get(self::SESSION_OWNER_KEY);

        if (! $user?->hasRole('customer')) {
            if ($sessionOwnerId !== null) {
                $request->session()->forget(['cart', self::SESSION_OWNER_KEY]);
            }

            return;
        }

        $accountCart = $this->storedCart($user);

        if ((int) $sessionOwnerId === $user->id) {
            $cart = $accountCart;
        } elseif ($sessionOwnerId === null) {
            $cart = $this->mergeCarts($accountCart, $this->normalizeCart($request->session()->get('cart', [])));
            $this->storeCustomerCart($user, $cart);
        } else {
            $cart = $accountCart;
        }

        $request->session()->put('cart', $cart);
        $request->session()->put(self::SESSION_OWNER_KEY, $user->id);
    }

    /**
     * @param  array<int|string, int|string>  $cart
     */
    public function saveForRequest(Request $request, array $cart): void
    {
        $cart = $this->normalizeCart($cart);
        if ($cart === []) {
            $request->session()->forget('cart');
        } else {
            $request->session()->put('cart', $cart);
        }

        $user = $request->user();

        if ($user?->hasRole('customer')) {
            $request->session()->put(self::SESSION_OWNER_KEY, $user->id);
            $this->storeCustomerCart($user, $cart);
        }
    }

    public function clearForRequest(Request $request): void
    {
        $request->session()->forget('cart');

        $user = $request->user();

        if ($user?->hasRole('customer')) {
            DB::table('customer_cart_items')->where('user_id', $user->id)->delete();
            $request->session()->put(self::SESSION_OWNER_KEY, $user->id);
        }
    }

    /**
     * @return array<int, int>
     */
    private function storedCart(User $user): array
    {
        return DB::table('customer_cart_items')
            ->where('user_id', $user->id)
            ->pluck('quantity', 'product_id')
            ->mapWithKeys(fn ($quantity, $productId) => [(int) $productId => (int) $quantity])
            ->all();
    }

    /**
     * @param  array<int|string, int|string>  $cart
     * @return array<int, int>
     */
    private function normalizeCart(array $cart): array
    {
        $normalized = [];

        foreach ($cart as $productId => $quantity) {
            $validProductId = filter_var((string) $productId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $validQuantity = filter_var($quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if ($validProductId !== false && $validQuantity !== false) {
                $normalized[$validProductId] = ($normalized[$validProductId] ?? 0) + $validQuantity;
            }
        }

        return $normalized;
    }

    /**
     * @param  array<int, int>  $accountCart
     * @param  array<int, int>  $guestCart
     * @return array<int, int>
     */
    private function mergeCarts(array $accountCart, array $guestCart): array
    {
        foreach ($guestCart as $productId => $quantity) {
            $accountCart[$productId] = ($accountCart[$productId] ?? 0) + $quantity;
        }

        return $accountCart;
    }

    /**
     * @param  array<int, int>  $cart
     */
    private function storeCustomerCart(User $user, array $cart): void
    {
        DB::transaction(function () use ($user, $cart): void {
            if ($cart === []) {
                DB::table('customer_cart_items')->where('user_id', $user->id)->delete();

                return;
            }

            $now = now();
            $rows = collect($cart)
                ->map(fn (int $quantity, int $productId) => [
                    'user_id' => $user->id,
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
                ->values()
                ->all();
            $productIds = array_keys($cart);

            DB::table('customer_cart_items')->upsert(
                $rows,
                ['user_id', 'product_id'],
                ['quantity', 'updated_at'],
            );
            DB::table('customer_cart_items')
                ->where('user_id', $user->id)
                ->whereNotIn('product_id', $productIds)
                ->delete();
        });
    }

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
