<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Money;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Product $firstProduct;

    private Product $secondProduct;

    private Product $otherStoreProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');

        $vendor = Vendor::factory()->create(['status' => Vendor::STATUS_ACTIVE]);
        $firstStore = Store::create([
            'vendor_id' => $vendor->id,
            'name' => 'First store',
            'slug' => 'first-store',
            'status' => Store::STATUS_ACTIVE,
        ]);
        $secondStore = Store::create([
            'vendor_id' => $vendor->id,
            'name' => 'Second store',
            'slug' => 'second-store',
            'status' => Store::STATUS_ACTIVE,
        ]);
        $category = Category::create([
            'name' => 'Food',
            'slug' => 'food',
            'is_active' => true,
        ]);

        $this->firstProduct = $this->createProduct($firstStore, $category, 'First product', 'first-product', '100.00', 5);
        $this->secondProduct = $this->createProduct($firstStore, $category, 'Second product', 'second-product', '250.50', 4);
        $this->otherStoreProduct = $this->createProduct($secondStore, $category, 'Other store product', 'other-store-product', '75.00', 10);
    }

    public function test_a_guest_can_add_update_and_remove_a_real_catalog_product_from_the_cart(): void
    {
        $this->withSession(['locale' => 'en'])
            ->post(route('cart.items.store', $this->firstProduct), ['quantity' => 2, 'buy_now' => 0])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart', [$this->firstProduct->id => 2]);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('First product')
            ->assertSee('Sign in to place your order. Your cart will be kept.')
            ->assertSee('Line total')
            ->assertSee('aria-label="Increase quantity"', false)
            ->assertSee('200.00 CDF')
            ->assertSee('value="2"', false);

        $this->patch(route('cart.items.update', $this->firstProduct), ['quantity' => 3])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart', [$this->firstProduct->id => 3]);

        $this->delete(route('cart.items.destroy', $this->firstProduct))
            ->assertRedirect(route('cart.index'))
            ->assertSessionMissing('cart');
    }

    public function test_a_guest_is_redirected_to_sign_in_before_checkout(): void
    {
        $this->withSession(['cart' => [$this->firstProduct->id => 1]])
            ->get(route('customer.checkout.create'))
            ->assertRedirect(route('login'));
    }

    public function test_quick_buy_keeps_the_selected_quantity_and_still_requires_sign_in(): void
    {
        $this->post(route('cart.items.store', $this->firstProduct), [
            'quantity' => 2,
            'buy_now' => 1,
        ])
            ->assertRedirect(route('customer.checkout.create'))
            ->assertSessionHas('cart', [$this->firstProduct->id => 2]);

        $this->get(route('customer.checkout.create'))
            ->assertRedirect(route('login'));
    }

    public function test_a_customer_can_quick_buy_and_go_directly_to_checkout(): void
    {
        $this->actingAs($this->customer)
            ->post(route('cart.items.store', $this->firstProduct), [
                'quantity' => 2,
                'buy_now' => 1,
            ])
            ->assertRedirect(route('customer.checkout.create'))
            ->assertSessionHas('cart', [$this->firstProduct->id => 2]);
    }

    public function test_a_customer_cart_is_restored_after_a_new_login(): void
    {
        DB::table('customer_cart_items')->insert([
            'user_id' => $this->customer->id,
            'product_id' => $this->firstProduct->id,
            'quantity' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession(['locale' => 'en'])
            ->post('/login', [
                'email' => $this->customer->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('home', absolute: false));

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('value="2"', false)
            ->assertSee('200.00 CDF');
    }

    public function test_guest_cart_is_merged_with_the_customer_cart_at_login(): void
    {
        DB::table('customer_cart_items')->insert([
            'user_id' => $this->customer->id,
            'product_id' => $this->firstProduct->id,
            'quantity' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession([
            'locale' => 'en',
            'cart' => [
                $this->firstProduct->id => 2,
                $this->secondProduct->id => 1,
            ],
        ])
            ->post('/login', [
                'email' => $this->customer->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('home', absolute: false));

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('value="3"', false)
            ->assertSee('300.00 CDF')
            ->assertSee('value="1"', false);

        $this->assertDatabaseHas('customer_cart_items', [
            'user_id' => $this->customer->id,
            'product_id' => $this->firstProduct->id,
            'quantity' => 3,
        ]);
        $this->assertDatabaseHas('customer_cart_items', [
            'user_id' => $this->customer->id,
            'product_id' => $this->secondProduct->id,
            'quantity' => 1,
        ]);
    }

    public function test_logged_out_customer_cart_is_not_exposed_to_the_next_guest(): void
    {
        DB::table('customer_cart_items')->insert([
            'user_id' => $this->customer->id,
            'product_id' => $this->firstProduct->id,
            'quantity' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('First product');

        $this->post('/logout')->assertRedirect();

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Votre panier est vide.')
            ->assertDontSee('First product');
    }

    public function test_updated_cart_quantity_is_used_in_the_checkout_summary(): void
    {
        $this->actingAs($this->customer)
            ->withSession(['locale' => 'en', 'cart' => [$this->firstProduct->id => 1]])
            ->patch(route('cart.items.update', $this->firstProduct), ['quantity' => 2])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('cart', [$this->firstProduct->id => 2]);

        $this->get(route('customer.checkout.create'))
            ->assertOk()
            ->assertSee('2 × First product')
            ->assertSee('Unit price')
            ->assertSee('200.00 CDF');
    }

    public function test_order_amounts_are_calculated_without_float_rounding(): void
    {
        $this->assertSame('0.30', Money::multiply('0.10', 3));
        $this->assertSame('0.60', Money::sum(['0.10', '0.20', '0.30']));
    }

    public function test_checkout_creates_one_order_per_store_and_reserves_stock(): void
    {
        $this->actingAs($this->customer)
            ->withSession(['locale' => 'en', 'cart' => [
                $this->firstProduct->id => 2,
                $this->secondProduct->id => 1,
                $this->otherStoreProduct->id => 3,
            ]])
            ->post(route('customer.checkout.store'), [
                'customer_name' => 'Aline Customer',
                'customer_phone' => '+243 900 000 001',
                'delivery_method' => 'delivery',
                'delivery_address' => 'Gombe, Kinshasa',
            ])
            ->assertRedirect(route('customer.orders.index'))
            ->assertSessionMissing('cart')
            ->assertSessionHas('placed_order_ids', fn (array $ids) => count($ids) === 2);

        $this->assertDatabaseMissing('customer_cart_items', [
            'user_id' => $this->customer->id,
        ]);

        $orders = Order::query()->with('items')->where('user_id', $this->customer->id)->get();

        $this->assertCount(2, $orders);

        $firstStoreOrder = $orders->firstWhere('store_id', $this->firstProduct->store_id);
        $secondStoreOrder = $orders->firstWhere('store_id', $this->otherStoreProduct->store_id);

        $this->assertSame('450.50', $firstStoreOrder->total);
        $this->assertSame('First store', $firstStoreOrder->store_name);
        $this->assertCount(2, $firstStoreOrder->items);
        $this->assertSame('225.00', $secondStoreOrder->total);
        $this->assertCount(1, $secondStoreOrder->items);
        $this->assertSame('Aline Customer', $firstStoreOrder->customer_name);
        $this->assertSame('Gombe, Kinshasa', $firstStoreOrder->delivery_address);
        $this->assertSame('delivery', $firstStoreOrder->delivery_method);
        $this->assertSame('cash', $firstStoreOrder->payment_method);
        $this->assertNull($firstStoreOrder->delivery_fee);

        $this->firstProduct->update(['name' => 'Updated product name', 'price' => '999.00']);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $firstStoreOrder->id,
            'product_id' => $this->firstProduct->id,
            'product_name' => 'First product',
            'unit_price' => '100.00',
        ]);

        $this->assertDatabaseHas('products', ['id' => $this->firstProduct->id, 'stock' => 3]);
        $this->assertDatabaseHas('products', ['id' => $this->secondProduct->id, 'stock' => 3]);
        $this->assertDatabaseHas('products', ['id' => $this->otherStoreProduct->id, 'stock' => 7]);

        $this->actingAs($this->customer)
            ->get(route('customer.orders.index'))
            ->assertOk()
            ->assertSee('First store')
            ->assertSee('Second store')
            ->assertSee('Order confirmed')
            ->assertSee($firstStoreOrder->order_number)
            ->assertSee($secondStoreOrder->order_number)
            ->assertSee('sm:hidden', false)
            ->assertSee('hidden overflow-x-auto sm:block', false);
    }

    public function test_order_confirmation_only_shows_orders_belonging_to_the_signed_in_customer(): void
    {
        $otherCustomer = User::factory()->create();
        $otherCustomer->assignRole('customer');

        $this->actingAs($this->customer)
            ->withSession(['locale' => 'fr', 'cart' => [$this->firstProduct->id => 1]])
            ->post(route('customer.checkout.store'), [
                'customer_name' => 'Aline Customer',
                'customer_phone' => '+243 900 000 001',
                'delivery_method' => 'delivery',
                'delivery_address' => 'Gombe, Kinshasa',
            ])
            ->assertRedirect(route('customer.orders.index'));

        $this->actingAs($otherCustomer)
            ->withSession(['locale' => 'fr'])
            ->get(route('customer.orders.index'))
            ->assertOk()
            ->assertDontSee('Commande confirmée');
    }

    public function test_order_confirmation_uses_french_translations(): void
    {
        $this->actingAs($this->customer)
            ->withSession(['locale' => 'fr', 'cart' => [$this->firstProduct->id => 1]])
            ->post(route('customer.checkout.store'), [
                'customer_name' => 'Aline Customer',
                'customer_phone' => '+243 900 000 001',
                'delivery_method' => 'delivery',
                'delivery_address' => 'Gombe, Kinshasa',
            ])
            ->assertRedirect(route('customer.orders.index'));

        $this->actingAs($this->customer)
            ->get(route('customer.orders.index'))
            ->assertOk()
            ->assertSee('Commande confirmée')
            ->assertSee('Chaque boutique vous contactera pour convenir du paiement et de la livraison.')
            ->assertSee('En attente');
    }

    public function test_customer_navigation_links_to_order_history(): void
    {
        $this->actingAs($this->customer)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee(route('customer.orders.index'), false);
    }

    public function test_cart_and_checkout_pages_use_the_selected_french_and_english_translations(): void
    {
        $cart = [$this->firstProduct->id => 1];

        $this->withSession(['locale' => 'fr', 'cart' => $cart])
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Votre panier');

        $this->actingAs($this->customer)
            ->withSession(['locale' => 'fr', 'cart' => $cart])
            ->get(route('customer.checkout.create'))
            ->assertOk()
            ->assertSee('Informations de livraison')
            ->assertSee('Une commande distincte sera créée pour chaque boutique présente dans votre panier.')
            ->assertSee('Retrait en boutique')
            ->assertSee('Le vendeur confirmera les frais de livraison avant l’expédition.');

        $this->withSession(['locale' => 'en', 'cart' => $cart])
            ->get(route('customer.checkout.create'))
            ->assertOk()
            ->assertSee('Delivery details')
            ->assertSee('A separate order will be created for each store in your cart.')
            ->assertSee('Store pickup')
            ->assertSee('The seller will confirm the delivery fee before dispatch.');
    }

    public function test_customer_can_choose_pickup_without_entering_a_delivery_address(): void
    {
        $this->actingAs($this->customer)
            ->withSession(['cart' => [$this->firstProduct->id => 1]])
            ->post(route('customer.checkout.store'), [
                'customer_name' => 'Aline Customer',
                'customer_phone' => '+243 900 000 001',
                'delivery_method' => 'pickup',
            ])
            ->assertRedirect(route('customer.orders.index'));

        $order = Order::query()->firstOrFail();

        $this->assertSame('pickup', $order->delivery_method);
        $this->assertSame('cash', $order->payment_method);
        $this->assertSame('0.00', $order->delivery_fee);
        $this->assertSame('', $order->delivery_address);
        $this->assertSame('100.00', $order->total);
    }

    public function test_checkout_rejects_insufficient_stock_without_creating_partial_orders(): void
    {
        $this->from(route('customer.checkout.create'))
            ->actingAs($this->customer)
            ->withSession(['cart' => [$this->firstProduct->id => 6]])
            ->post(route('customer.checkout.store'), [
                'customer_name' => 'Aline Customer',
                'customer_phone' => '+243 900 000 001',
                'delivery_method' => 'delivery',
                'delivery_address' => 'Gombe, Kinshasa',
            ])
            ->assertRedirect(route('customer.checkout.create'))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('products', ['id' => $this->firstProduct->id, 'stock' => 5]);
    }

    public function test_products_from_the_same_store_with_different_currencies_cannot_be_combined(): void
    {
        $this->secondProduct->update(['currency' => 'USD']);

        $this->from(route('customer.checkout.create'))
            ->actingAs($this->customer)
            ->withSession(['cart' => [
                $this->firstProduct->id => 1,
                $this->secondProduct->id => 1,
            ]])
            ->post(route('customer.checkout.store'), [
                'customer_name' => 'Aline Customer',
                'customer_phone' => '+243 900 000 001',
                'delivery_method' => 'delivery',
                'delivery_address' => 'Gombe, Kinshasa',
            ])
            ->assertRedirect(route('customer.checkout.create'))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_cancelling_a_pending_order_restores_reserved_stock_and_other_customers_cannot_view_it(): void
    {
        $this->actingAs($this->customer)
            ->withSession(['cart' => [$this->firstProduct->id => 2]])
            ->post(route('customer.checkout.store'), [
                'customer_name' => 'Aline Customer',
                'customer_phone' => '+243 900 000 001',
                'delivery_method' => 'delivery',
                'delivery_address' => 'Gombe, Kinshasa',
            ])
            ->assertRedirect(route('customer.orders.index'));

        $order = Order::query()->firstOrFail();
        $this->assertDatabaseHas('products', ['id' => $this->firstProduct->id, 'stock' => 3]);

        $otherCustomer = User::factory()->create();
        $otherCustomer->assignRole('customer');

        $this->actingAs($otherCustomer)
            ->get(route('customer.orders.show', $order))
            ->assertNotFound();

        $this->actingAs($this->customer)
            ->post(route('customer.orders.cancel', $order))
            ->assertRedirect(route('customer.orders.show', $order))
            ->assertSessionHas('success', __('Order cancelled and reserved stock returned.'));

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => Order::STATUS_CANCELLED]);
        $this->assertDatabaseHas('products', ['id' => $this->firstProduct->id, 'stock' => 5]);

        $this->actingAs($this->customer)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('First product')
            ->assertSee(__('Cancelled'));
    }

    private function createProduct(Store $store, Category $category, string $name, string $slug, string $price, int $stock): Product
    {
        return Product::create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'name' => $name,
            'slug' => $slug,
            'price' => $price,
            'currency' => 'CDF',
            'stock' => $stock,
            'is_demo' => false,
            'status' => Product::STATUS_ACTIVE,
        ]);
    }
}
