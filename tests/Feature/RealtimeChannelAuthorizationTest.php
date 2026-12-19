<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Tests\TestCase;

class RealtimeChannelAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_channel_is_authorized_only_for_the_customer_vendor_assigned_driver_or_staff(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $customer = User::factory()->create()->assignRole('customer');
        $vendorUser = User::factory()->create()->assignRole('vendor');
        $deliveryUser = User::factory()->create()->assignRole('delivery');
        $otherCustomer = User::factory()->create()->assignRole('customer');
        $supportUser = User::factory()->create()->assignRole('support');
        $adminUser = User::factory()->create()->assignRole('admin');
        $vendor = Vendor::factory()->create([
            'user_id' => $vendorUser->id,
            'status' => Vendor::STATUS_ACTIVE,
        ]);
        $store = Store::create([
            'vendor_id' => $vendor->id,
            'name' => 'Private channel store',
            'slug' => 'private-channel-store',
            'status' => Store::STATUS_ACTIVE,
        ]);
        $order = Order::create([
            'order_number' => 'SM-PRIVATE-001',
            'user_id' => $customer->id,
            'store_id' => $store->id,
            'store_name' => $store->name,
            'customer_name' => $customer->name,
            'customer_phone' => '+243900000000',
            'delivery_address' => 'Goma',
            'delivery_method' => 'delivery',
            'payment_method' => 'cash',
            'delivery_fee' => '5.00',
            'assigned_delivery_user_id' => $deliveryUser->id,
            'status' => Order::STATUS_CONFIRMED,
            'currency' => 'CDF',
            'subtotal' => '50.00',
            'total' => '55.00',
        ]);

        $authorize = Broadcast::connection()->getChannels()->get('orders.{orderId}');

        $this->assertTrue($authorize($customer, $order->id));
        $this->assertTrue($authorize($vendorUser, $order->id));
        $this->assertTrue($authorize($deliveryUser, $order->id));
        $this->assertTrue($authorize($supportUser, $order->id));
        $this->assertTrue($authorize($adminUser, $order->id));
        $this->assertFalse($authorize($otherCustomer, $order->id));
        $this->assertFalse($authorize($deliveryUser, $order->id + 1));

        $authorizeConversation = Broadcast::connection()->getChannels()->get('order-conversations.{orderId}');
        $this->assertTrue($authorizeConversation($customer, $order->id));
        $this->assertTrue($authorizeConversation($vendorUser, $order->id));
        $this->assertTrue($authorizeConversation($supportUser, $order->id));
        $this->assertFalse($authorizeConversation($deliveryUser, $order->id));
        $this->assertFalse($authorizeConversation($otherCustomer, $order->id));
    }
}
