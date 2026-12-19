<?php

namespace Tests\Feature;

use App\Financial\OrderFinancialSnapshotService;
use App\Models\Category;
use App\Models\Order;
use App\Models\PlatformSetting;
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

    public function test_a_guest_is_redirected_to_sign_in_from_customer_order_history(): void
    {
        $this->get(route('customer.orders.index'))
            ->assertRedirect(route('login'));
    }

    public function test_vendor_and_admin_keep_their_routes_without_customer_order_access(): void
    {
        $vendor = $this->firstProduct->store->vendor;
        $vendorUser = $vendor->user;
        $vendorUser->assignRole('vendor');

        $this->actingAs($vendorUser)
            ->get(route('vendor.orders.index'))
            ->assertOk();

        $this->actingAs($vendorUser)
            ->get(route('customer.orders.index'))
            ->assertForbidden();

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('customer.orders.index'))
            ->assertForbidden();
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
        PlatformSetting::updateOrCreate(['key' => 'commission_rate'], ['value' => '10.00']);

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
        $this->assertSame('10.00', $firstStoreOrder->latestFinancialSnapshot->commission_rate);
        $this->assertSame('45.05', $firstStoreOrder->latestFinancialSnapshot->commission_amount);
        $this->assertSame('405.45', $firstStoreOrder->latestFinancialSnapshot->seller_net_amount);
        $this->assertNull($firstStoreOrder->latestFinancialSnapshot->delivery_fee);

        PlatformSetting::updateOrCreate(['key' => 'commission_rate'], ['value' => '25.00']);
        $this->assertSame('10.00', $firstStoreOrder->latestFinancialSnapshot->fresh()->commission_rate);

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

    public function test_a_customer_can_manage_saved_delivery_addresses_and_keep_one_default(): void
    {
        $this->actingAs($this->customer)
            ->withSession(['locale' => 'en'])
            ->get(route('customer.addresses.index'))
            ->assertOk()
            ->assertSee('Add a delivery address');

        $this->actingAs($this->customer)
            ->post(route('customer.addresses.store'), [
                'label' => 'Home',
                'recipient_name' => 'Aline Customer',
                'phone' => '+243 900 000 001',
                'address' => 'Avenue de la Paix 12',
                'city' => 'Goma',
                'province' => 'North Kivu',
                'is_default' => '1',
            ])
            ->assertRedirect(route('customer.addresses.index'));

        $firstAddress = $this->customer->addresses()->firstOrFail();

        $this->actingAs($this->customer)
            ->post(route('customer.addresses.store'), [
                'label' => 'Work',
                'recipient_name' => 'Aline Customer',
                'phone' => '+243 900 000 002',
                'address' => 'Boulevard du Lac 5',
                'city' => 'Goma',
                'province' => 'North Kivu',
                'is_default' => '1',
            ])
            ->assertRedirect(route('customer.addresses.index'));

        $secondAddress = $this->customer->addresses()->where('label', 'Work')->firstOrFail();
        $this->assertFalse($firstAddress->fresh()->is_default);
        $this->assertTrue($secondAddress->is_default);

        $this->actingAs($this->customer)
            ->put(route('customer.addresses.update', $secondAddress), [
                'label' => 'Office',
                'recipient_name' => 'Aline Customer',
                'phone' => '+243 900 000 002',
                'address' => 'Boulevard du Lac 5',
                'city' => 'Goma',
                'province' => 'North Kivu',
                'is_default' => '1',
            ])
            ->assertRedirect(route('customer.addresses.index'));
        $this->assertSame('Office', $secondAddress->fresh()->label);

        $this->actingAs($this->customer)
            ->patch(route('customer.addresses.default', $firstAddress))
            ->assertRedirect(route('customer.addresses.index'));
        $this->assertTrue($firstAddress->fresh()->is_default);
        $this->assertFalse($secondAddress->fresh()->is_default);

        $this->actingAs($this->customer)
            ->delete(route('customer.addresses.destroy', $firstAddress))
            ->assertRedirect(route('customer.addresses.index'));
        $this->assertTrue($secondAddress->fresh()->is_default);
    }

    public function test_checkout_uses_the_customers_saved_address_instead_of_tampered_form_details(): void
    {
        $address = $this->customer->addresses()->create([
            'label' => 'Home',
            'recipient_name' => 'Aline Customer',
            'phone' => '+243 900 000 001',
            'address' => 'Avenue de la Paix 12',
            'city' => 'Goma',
            'province' => 'North Kivu',
            'instructions' => 'Blue gate',
            'is_default' => true,
        ]);

        $this->actingAs($this->customer)
            ->withSession(['locale' => 'en', 'cart' => [$this->firstProduct->id => 1]])
            ->get(route('customer.checkout.create'))
            ->assertOk()
            ->assertSee('Use a saved address')
            ->assertSee('Avenue de la Paix 12')
            ->assertSee('selected', false);

        $this->actingAs($this->customer)
            ->withSession(['cart' => [$this->firstProduct->id => 1]])
            ->post(route('customer.checkout.store'), [
                'address_id' => $address->id,
                'customer_name' => 'Tampered name',
                'customer_phone' => '+243 999 999 999',
                'delivery_method' => 'delivery',
                'delivery_address' => 'Tampered address',
            ])
            ->assertRedirect(route('customer.orders.index'));

        $order = Order::query()->firstOrFail();
        $this->assertSame('Aline Customer', $order->customer_name);
        $this->assertSame('+243 900 000 001', $order->customer_phone);
        $this->assertSame('Avenue de la Paix 12, Goma, North Kivu, Blue gate', $order->delivery_address);
    }

    public function test_a_customer_cannot_use_another_customers_saved_address(): void
    {
        $otherCustomer = User::factory()->create();
        $otherCustomer->assignRole('customer');
        $address = $otherCustomer->addresses()->create([
            'label' => 'Private',
            'recipient_name' => 'Other Customer',
            'phone' => '+243 900 000 009',
            'address' => 'Private address',
        ]);

        $this->actingAs($this->customer)
            ->get(route('customer.addresses.index'))
            ->assertOk()
            ->assertDontSee('Private address');

        $this->actingAs($this->customer)
            ->put(route('customer.addresses.update', $address), [
                'label' => 'Stolen',
                'recipient_name' => 'Aline Customer',
                'phone' => '+243 900 000 001',
                'address' => 'My address',
            ])
            ->assertNotFound();

        $this->from(route('customer.checkout.create'))
            ->actingAs($this->customer)
            ->withSession(['cart' => [$this->firstProduct->id => 1]])
            ->post(route('customer.checkout.store'), [
                'address_id' => $address->id,
                'customer_name' => 'Aline Customer',
                'customer_phone' => '+243 900 000 001',
                'delivery_method' => 'delivery',
                'delivery_address' => 'Goma',
            ])
            ->assertRedirect(route('customer.checkout.create'))
            ->assertSessionHasErrors('address_id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_only_a_customer_who_confirms_receipt_can_publish_a_product_review(): void
    {
        $this->actingAs($this->customer)
            ->withSession(['cart' => [$this->firstProduct->id => 1]])
            ->post(route('customer.checkout.store'), [
                'customer_name' => 'Aline Customer',
                'customer_phone' => '+243 900 000 001',
                'delivery_method' => 'delivery',
                'delivery_address' => 'Mont-Ngafula',
            ])
            ->assertRedirect(route('customer.orders.index'));

        $order = Order::query()->firstOrFail();
        $reviewUrl = route('customer.orders.products.reviews.store', [$order, $this->firstProduct]);

        $this->actingAs($this->customer)
            ->post($reviewUrl, ['rating' => 5, 'body' => 'Excellent quality'])
            ->assertNotFound();

        $this->actingAs($this->customer)
            ->post(route('customer.orders.received', $order))
            ->assertSessionHasErrors('order');

        $deliveryUser = User::factory()->create()->assignRole('delivery');
        $order->update([
            'assigned_delivery_user_id' => $deliveryUser->id,
            'delivery_fee' => '0.00',
            'status' => Order::STATUS_DELIVERED,
        ]);
        app(OrderFinancialSnapshotService::class)->record($order, '0.00', $order->total);

        $this->actingAs($this->customer)
            ->post(route('customer.orders.received', $order))
            ->assertRedirect(route('customer.orders.show', $order));

        $this->actingAs($this->customer)
            ->post($reviewUrl, ['rating' => 5, 'body' => 'Excellent quality'])
            ->assertRedirect(route('customer.orders.show', $order));

        $this->actingAs($this->customer)
            ->post($reviewUrl, ['rating' => 4, 'body' => 'Still a good product'])
            ->assertRedirect(route('customer.orders.show', $order));

        $this->assertDatabaseCount('product_reviews', 1);
        $this->assertDatabaseHas('product_reviews', [
            'user_id' => $this->customer->id,
            'order_id' => $order->id,
            'product_id' => $this->firstProduct->id,
            'rating' => 4,
            'body' => 'Still a good product',
        ]);

        $this->withSession(['locale' => 'en'])
            ->get(route('products.show', $this->firstProduct->slug))
            ->assertOk()
            ->assertSee('Verified customer reviews')
            ->assertSee('Still a good product')
            ->assertSee('Verified purchase');
    }

    public function test_customer_and_store_vendor_can_exchange_private_order_messages_and_notifications(): void
    {
        $this->actingAs($this->customer)
            ->withSession(['cart' => [$this->firstProduct->id => 1]])
            ->post(route('customer.checkout.store'), [
                'customer_name' => 'Aline Customer',
                'customer_phone' => '+243 900 000 001',
                'delivery_method' => 'delivery',
                'delivery_address' => 'Mont-Ngafula',
            ])
            ->assertRedirect(route('customer.orders.index'));

        $order = Order::query()->firstOrFail();
        $vendorUser = $this->firstProduct->store->vendor->user;
        $vendorUser->assignRole('vendor');
        $customerThread = route('customer.messages.order', $order);
        $vendorThread = route('vendor.messages.order', $order);

        $this->actingAs($this->customer)
            ->withSession(['locale' => 'en'])
            ->get($customerThread)
            ->assertOk()
            ->assertSee('Conversation with First store');

        $this->post($customerThread, ['body' => 'Please confirm your delivery hours.'])
            ->assertRedirect();

        $this->get(route('customer.messages.index'))
            ->assertOk()
            ->assertSee('Please confirm your delivery hours.')
            ->assertSee('href="'.route('customer.messages.index').'"', false)
            ->assertSee('href="'.route('customer.notifications.index').'"', false);

        $notification = $vendorUser->notifications()->firstOrFail();
        $this->assertSame(parse_url($vendorThread, PHP_URL_PATH), $notification->data['url']);
        $this->assertSame('order:'.$order->id, $notification->data['thread_key']);

        $this->actingAs($vendorUser)
            ->withSession(['locale' => 'en'])
            ->get(route('vendor.messages.index'))
            ->assertOk()
            ->assertSee('Please confirm your delivery hours.')
            ->assertSee('aria-label="Unread messages" title="Unread messages" class="rounded-full bg-orange-600 px-2 py-0.5 text-xs font-bold text-white">1</span>', false)
            ->assertSee('href="'.route('vendor.messages.index').'"', false)
            ->assertSee('href="'.route('vendor.notifications.index').'"', false);

        $this->actingAs($vendorUser)
            ->withSession(['locale' => 'en'])
            ->get($vendorThread)
            ->assertOk()
            ->assertSee('Please confirm your delivery hours.');

        $this->assertNotNull($vendorUser->notifications()->firstOrFail()->read_at);
        $this->assertNotNull(DB::table('marketplace_messages')->value('read_at'));

        $this->post($vendorThread, ['body' => 'We will contact you shortly.'])
            ->assertRedirect();

        $this->actingAs($this->customer)
            ->withSession(['locale' => 'en'])
            ->get($customerThread)
            ->assertOk()
            ->assertSee('We will contact you shortly.');

        $this->assertDatabaseCount('marketplace_messages', 2);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->customer->id,
            'notifiable_type' => User::class,
        ]);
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

        $this->actingAs($this->customer)
            ->get(route('customer.orders.index'))
            ->assertOk()
            ->assertSee($order->order_number);

        $this->actingAs($otherCustomer)
            ->get(route('customer.orders.show', $order))
            ->assertNotFound();

        $this->actingAs($otherCustomer)
            ->get(route('customer.orders.index'))
            ->assertOk()
            ->assertDontSee($order->order_number);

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
