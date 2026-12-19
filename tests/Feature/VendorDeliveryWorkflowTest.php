<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorDeliveryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $vendorUser;

    private User $deliveryUser;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->customer = User::factory()->create()->assignRole('customer');
        $this->vendorUser = User::factory()->create()->assignRole('vendor');
        $this->deliveryUser = User::factory()->create()->assignRole('delivery');

        $vendor = Vendor::factory()->create([
            'user_id' => $this->vendorUser->id,
            'status' => Vendor::STATUS_ACTIVE,
        ]);
        $store = Store::create([
            'vendor_id' => $vendor->id,
            'name' => 'Workflow store',
            'slug' => 'workflow-store',
            'status' => Store::STATUS_ACTIVE,
        ]);

        $this->order = Order::create([
            'order_number' => 'SM-WORKFLOW-001',
            'user_id' => $this->customer->id,
            'store_id' => $store->id,
            'store_name' => $store->name,
            'customer_name' => $this->customer->name,
            'customer_phone' => '+243900000000',
            'delivery_address' => 'Kinshasa',
            'delivery_method' => 'delivery',
            'payment_method' => 'cash',
            'delivery_fee' => null,
            'status' => Order::STATUS_PENDING,
            'currency' => 'CDF',
            'subtotal' => '100.00',
            'total' => '100.00',
        ]);
    }

    public function test_vendor_confirms_fee_assigns_driver_and_delivery_is_completed_by_customer(): void
    {
        $this->actingAs($this->vendorUser)
            ->patch(route('vendor.orders.status', $this->order), [
                'status' => Order::STATUS_CONFIRMED,
                'delivery_fee' => '25.00',
            ])
            ->assertRedirect(route('vendor.orders.index'));

        $this->assertDatabaseHas('orders', [
            'id' => $this->order->id,
            'status' => Order::STATUS_CONFIRMED,
            'delivery_fee' => '25.00',
            'total' => '125.00',
        ]);

        $this->actingAs($this->vendorUser)
            ->patch(route('vendor.orders.status', $this->order), ['status' => Order::STATUS_PREPARING])
            ->assertRedirect(route('vendor.orders.index'));

        $this->actingAs($this->vendorUser)
            ->patch(route('vendor.orders.status', $this->order), ['status' => Order::STATUS_READY_FOR_PICKUP])
            ->assertRedirect(route('vendor.orders.index'));

        $this->actingAs($this->vendorUser)
            ->patch(route('vendor.orders.delivery-assignment', $this->order), [
                'delivery_user_id' => $this->deliveryUser->id,
            ])
            ->assertRedirect(route('vendor.orders.index'));

        $this->actingAs($this->deliveryUser)
            ->patch(route('delivery.orders.status', $this->order), ['status' => Order::STATUS_OUT_FOR_DELIVERY])
            ->assertRedirect(route('delivery.orders.index'));

        $this->actingAs($this->deliveryUser)
            ->patch(route('delivery.orders.status', $this->order), ['status' => Order::STATUS_DELIVERED])
            ->assertRedirect(route('delivery.orders.index'));

        $this->assertDatabaseMissing('delivery_fee_earnings', [
            'order_id' => $this->order->id,
        ]);

        $this->actingAs($this->customer)
            ->post(route('customer.orders.received', $this->order))
            ->assertRedirect(route('customer.orders.show', $this->order));

        $this->assertDatabaseHas('orders', [
            'id' => $this->order->id,
            'status' => Order::STATUS_COMPLETED,
            'assigned_delivery_user_id' => $this->deliveryUser->id,
        ]);
        $this->assertDatabaseHas('delivery_fee_earnings', [
            'order_id' => $this->order->id,
            'delivery_user_id' => $this->deliveryUser->id,
            'amount' => '25.00',
            'currency' => 'CDF',
            'validated_by' => $this->customer->id,
        ]);
        $this->actingAs($this->customer)
            ->post(route('customer.orders.received', $this->order))
            ->assertSessionHasErrors('order');
        $this->assertDatabaseCount('delivery_fee_earnings', 1);
    }

    public function test_pickup_receipt_does_not_create_a_delivery_fee_earning(): void
    {
        $this->order->update([
            'delivery_method' => 'pickup',
            'delivery_fee' => '0.00',
            'status' => Order::STATUS_READY_FOR_PICKUP,
        ]);

        $this->actingAs($this->customer)
            ->post(route('customer.orders.received', $this->order))
            ->assertRedirect(route('customer.orders.show', $this->order));

        $this->assertDatabaseMissing('delivery_fee_earnings', [
            'order_id' => $this->order->id,
        ]);
    }

    public function test_customer_cannot_confirm_receipt_before_the_order_is_ready(): void
    {
        $this->actingAs($this->customer)
            ->post(route('customer.orders.received', $this->order))
            ->assertSessionHasErrors('order');

        $this->assertDatabaseHas('orders', [
            'id' => $this->order->id,
            'status' => Order::STATUS_PENDING,
        ]);
    }

    public function test_only_an_assigned_delivery_user_can_update_the_delivery(): void
    {
        $anotherDeliveryUser = User::factory()->create()->assignRole('delivery');

        $this->actingAs($anotherDeliveryUser)
            ->patch(route('delivery.orders.status', $this->order), ['status' => Order::STATUS_OUT_FOR_DELIVERY])
            ->assertNotFound();
    }
}
