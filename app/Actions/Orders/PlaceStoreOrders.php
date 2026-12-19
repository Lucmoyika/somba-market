<?php

namespace App\Actions\Orders;

use App\Financial\OrderFinancialSnapshotService;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlaceStoreOrders
{
    public function __construct(
        private readonly OrderFinancialSnapshotService $financialSnapshots,
    ) {}

    /**
     * @param  array<int|string, int|string>  $cart
     * @param  array{customer_name: string, customer_phone: string, delivery_address: string, delivery_method: string}  $customerDetails
     * @return Collection<int, Order>
     */
    public function execute(User $customer, array $cart, array $customerDetails): Collection
    {
        return DB::transaction(function () use ($customer, $cart, $customerDetails): Collection {
            if ($cart === []) {
                throw ValidationException::withMessages([
                    'cart' => __('Your cart is empty.'),
                ]);
            }

            $quantities = [];

            foreach ($cart as $productId => $quantity) {
                $validProductId = filter_var((string) $productId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $validQuantity = filter_var($quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

                if ($validProductId === false || $validQuantity === false) {
                    throw ValidationException::withMessages([
                        'cart' => __('Your cart contains invalid items. Review it and try again.'),
                    ]);
                }

                $quantities[$validProductId] = $validQuantity;
            }

            $products = Product::query()
                ->availableForPurchase()
                ->whereKey(array_keys($quantities))
                ->with('store')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($quantities)) {
                throw ValidationException::withMessages([
                    'cart' => __('Some items in your cart are no longer available. Review your cart.'),
                ]);
            }

            $items = collect($quantities)->map(function (int $quantity, int $productId) use ($products): array {
                $product = $products->get($productId);

                if ($product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'cart' => __('Only :available of :product are currently available.', [
                            'available' => $product->stock,
                            'product' => $product->name,
                        ]),
                    ]);
                }

                $lineTotal = Money::multiply($product->price, $quantity);

                if ($lineTotal === null) {
                    throw ValidationException::withMessages([
                        'cart' => __('The order total is too large to process.'),
                    ]);
                }

                return [
                    'product' => $product,
                    'quantity' => $quantity,
                    'line_total' => $lineTotal,
                ];
            });

            $storeGroups = $items->groupBy(fn (array $item) => $item['product']->store_id);

            foreach ($storeGroups as $storeItems) {
                if ($storeItems->pluck('product.currency')->unique()->count() > 1) {
                    throw ValidationException::withMessages([
                        'cart' => __('Products from the same store must use the same currency to check out.'),
                    ]);
                }
            }

            return $storeGroups->map(function (Collection $storeItems) use ($customer, $customerDetails): Order {
                $firstItem = $storeItems->first();
                $store = $firstItem['product']->store;
                $subtotal = Money::sum($storeItems->pluck('line_total')->all());

                if ($subtotal === null) {
                    throw ValidationException::withMessages([
                        'cart' => __('The order total is too large to process.'),
                    ]);
                }

                $order = Order::query()->create([
                    'order_number' => 'SM-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                    'user_id' => $customer->id,
                    'store_id' => $store->id,
                    'store_name' => $store->name,
                    'customer_name' => $customerDetails['customer_name'],
                    'customer_phone' => $customerDetails['customer_phone'],
                    'delivery_address' => $customerDetails['delivery_address'],
                    'delivery_method' => $customerDetails['delivery_method'],
                    'payment_method' => 'cash',
                    'delivery_fee' => $customerDetails['delivery_method'] === 'pickup' ? '0.00' : null,
                    'status' => Order::STATUS_PENDING,
                    'currency' => $firstItem['product']->currency,
                    'subtotal' => $subtotal,
                    'total' => $subtotal,
                ]);

                $this->financialSnapshots->record(
                    $order,
                    $order->delivery_fee,
                    $order->total,
                );

                foreach ($storeItems as $item) {
                    $product = $item['product'];
                    $quantity = $item['quantity'];

                    $order->items()->create([
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'sku' => $product->sku,
                        'unit_price' => $product->price,
                        'quantity' => $quantity,
                        'line_total' => $item['line_total'],
                    ]);

                    $product->decrement('stock', $quantity);
                }

                return $order;
            })->values();
        });
    }
}
