<?php

namespace Tests\Feature;

use App\Financial\FinanceOverview;
use App\Financial\DeliveryBalance;
use App\Financial\OrderFinancialSnapshotService;
use App\Financial\VendorBalance;
use App\Models\DeliverySettlement;
use App\Models\Order;
use App\Models\OrderFinancialSnapshot;
use App\Models\OrderRefund;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\Store;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Money;
use App\Models\VendorSettlement;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use LogicException;

class FinancialLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_financial_snapshots_preserve_the_rate_and_use_exact_minor_unit_rounding(): void
    {
        $this->seed(RolePermissionSeeder::class);
        PlatformSetting::updateOrCreate(['key' => 'commission_rate'], ['value' => '7.50']);

        [$order] = $this->createPaidOrder('100.00', '10.00', Order::STATUS_CONFIRMED);
        $snapshots = app(OrderFinancialSnapshotService::class);

        $first = $snapshots->record($order, null, '100.00');
        PlatformSetting::updateOrCreate(['key' => 'commission_rate'], ['value' => '22.00']);
        $second = $snapshots->record($order, '10.00', '110.00');

        $this->assertSame('7.50', $first->commission_rate);
        $this->assertSame('7.50', $second->commission_rate);
        $this->assertSame('7.50', $first->commission_amount);
        $this->assertSame('92.50', $second->seller_net_amount);
        $this->assertSame('10.00', $second->delivery_fee);
        $this->assertSame('110.00', $second->customer_total);
        $this->assertSame(2, OrderFinancialSnapshot::query()->where('order_id', $order->id)->count());
        $this->assertSame('0.01', Money::percentage('0.05', '10.00'));
        $this->assertSame('1.00', Money::percentage('1.00', '100.00'));
    }

    public function test_admin_can_record_manual_settlement_and_partial_refund_without_provider_payouts(): void
    {
        $this->seed(RolePermissionSeeder::class);
        PlatformSetting::updateOrCreate(['key' => 'commission_rate'], ['value' => '10.00']);
        [$order, $vendor] = $this->createPaidOrder('100.00', '10.00', Order::STATUS_COMPLETED);
        app(OrderFinancialSnapshotService::class)->record($order, '10.00', '110.00');

        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('super_admin');

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.finance.index'))
            ->assertOk()
            ->assertSee('Verified customer payments')
            ->assertSee('Platform commission')
            ->assertSee('Seller balance due');

        $this->actingAs($admin)
            ->post(route('admin.finance.settlements.store'), [
                'vendor_id' => $vendor->id,
                'amount' => '20.00',
                'currency' => 'CDF',
                'payment_method' => 'Mobile money - manual',
                'reference' => 'MANUAL-SETTLEMENT-001',
                'settlement_date' => now()->toDateString(),
            ])
            ->assertRedirect(route('admin.finance.index'));

        $settlement = VendorSettlement::query()->sole();
        $this->actingAs($admin)
            ->patch(route('admin.finance.settlements.update', $settlement), [
                'status' => VendorSettlement::STATUS_PAID,
            ])
            ->assertRedirect(route('admin.finance.index'));

        $refundIdempotencyKey = (string) Str::uuid();
        $this->actingAs($admin)
            ->post(route('admin.finance.refunds.store', $order), [
                'idempotency_key' => $refundIdempotencyKey,
                'item_amount' => '50.00',
                'delivery_amount' => '5.00',
                'reason' => 'Partial customer refund',
            ])
            ->assertRedirect(route('admin.finance.index'));
        $this->actingAs($admin)
            ->post(route('admin.finance.refunds.store', $order), [
                'idempotency_key' => $refundIdempotencyKey,
                'item_amount' => '50.00',
                'delivery_amount' => '5.00',
                'reason' => 'Retry of the same request',
            ])
            ->assertRedirect(route('admin.finance.index'));

        $refund = $order->refunds()->sole();
        $this->assertSame('55.00', $refund->amount);
        $this->assertSame('5.00', $refund->commission_reversal);
        $this->assertSame('45.00', $refund->seller_reversal);

        $this->actingAs($admin)
            ->patch(route('admin.finance.refunds.update', $refund), [
                'status' => 'refunded',
                'payment_method' => 'Manual mobile money',
                'reference' => 'MANUAL-REFUND-001',
            ])
            ->assertRedirect(route('admin.finance.index'));

        $totals = app(FinanceOverview::class)->totals()->get('CDF');
        $this->assertSame('110.00', $totals['client_payments']);
        $this->assertSame('5.00', $totals['platform_commission']);
        $this->assertSame('25.00', $totals['seller_due']);
        $this->assertSame('20.00', $totals['seller_paid']);
        $this->assertDatabaseCount('financial_audit_entries', 4);
        $this->assertSame('refunded', $refund->fresh()->status);
    }

    public function test_financial_snapshots_cannot_be_updated_or_deleted(): void
    {
        $this->seed(RolePermissionSeeder::class);
        [$order] = $this->createPaidOrder('100.00', '0.00', Order::STATUS_COMPLETED);
        $snapshot = app(OrderFinancialSnapshotService::class)->record($order, '0.00', '100.00', '10.00');

        try {
            $snapshot->update(['commission_amount' => '0.00']);
            $this->fail('Financial snapshots must not be updated.');
        } catch (LogicException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(LogicException::class);
        $snapshot->delete();
    }

    public function test_settlement_cannot_exceed_available_seller_balance_and_is_admin_only(): void
    {
        $this->seed(RolePermissionSeeder::class);
        [$order, $vendor] = $this->createPaidOrder('100.00', '0.00', Order::STATUS_COMPLETED);
        app(OrderFinancialSnapshotService::class)->record($order, '0.00', '100.00', '10.00');

        $customer = User::factory()->create(['email_verified_at' => now()]);
        $customer->assignRole('customer');
        $this->actingAs($customer)
            ->get(route('admin.finance.index'))
            ->assertForbidden();

        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('super_admin');
        $this->actingAs($admin)
            ->post(route('admin.finance.settlements.store'), [
                'vendor_id' => $vendor->id,
                'amount' => '100.01',
                'currency' => 'CDF',
                'payment_method' => 'Cash',
                'reference' => 'OVER-BALANCE-001',
                'settlement_date' => now()->toDateString(),
            ])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('vendor_settlements', 0);
    }

    public function test_legacy_delivery_amounts_and_refunds_are_excluded_from_seller_payables(): void
    {
        $this->seed(RolePermissionSeeder::class);
        [$order, $vendor] = $this->createPaidOrder('100.00', '10.00', Order::STATUS_COMPLETED);
        $snapshot = app(OrderFinancialSnapshotService::class)->record($order, '10.00', '110.00', '10.00');
        DB::table('order_financial_snapshots')
            ->where('id', $snapshot->id)
            ->update(['seller_net_amount' => '100.00']);

        $order->refunds()->create([
            'payment_id' => $order->payments()->sole()->id,
            'created_by' => $order->user_id,
            'idempotency_key' => (string) Str::uuid(),
            'amount' => '55.00',
            'item_amount' => '50.00',
            'delivery_amount' => '5.00',
            'commission_reversal' => '5.00',
            'seller_reversal' => '50.00',
            'currency' => 'CDF',
            'status' => 'refunded',
            'reason' => 'Legacy delivery refund',
        ]);

        $balance = app(VendorBalance::class)->for($vendor, 'CDF');

        $this->assertSame('90.00', $balance['earned']);
        $this->assertSame('45.00', $balance['refunded']);
        $this->assertSame('45.00', $balance['due']);
        $this->assertSame('45.00', $balance['available']);
    }

    public function test_delivery_balances_are_separate_and_manual_settlements_reserve_until_paid(): void
    {
        $this->seed(RolePermissionSeeder::class);
        [$order] = $this->createPaidOrder('100.00', '25.00', Order::STATUS_COMPLETED);
        app(OrderFinancialSnapshotService::class)->record($order, '25.00', '125.00', '10.00');
        $deliveryUser = User::factory()->create(['email_verified_at' => now()]);
        $deliveryUser->assignRole('delivery');
        $order->deliveryFeeEarning()->create([
            'delivery_user_id' => $deliveryUser->id,
            'validated_by' => $order->user_id,
            'amount' => '25.00',
            'currency' => 'CDF',
            'validated_at' => now(),
        ]);

        $balance = app(DeliveryBalance::class)->for($deliveryUser, 'CDF');
        $this->assertSame('90.00', app(VendorBalance::class)->for($order->store->vendor, 'CDF')['earned']);
        $this->assertSame('25.00', $balance['due']);
        $this->assertSame('25.00', app(FinanceOverview::class)->totals()->get('CDF')['delivery_due']);

        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('super_admin');
        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.finance.index'))
            ->assertOk()
            ->assertSee('Delivery balance due')
            ->assertSee('Delivery balances by currency')
            ->assertSee('Validated delivery fees')
            ->assertSee('25.00 CDF');

        $this->actingAs($admin)
            ->post(route('admin.finance.delivery-settlements.store'), [
                'delivery_user_id' => $deliveryUser->id,
                'amount' => '20.00',
                'currency' => 'CDF',
                'payment_method' => 'Mobile money - manual',
                'reference' => 'DRIVER-SETTLEMENT-001',
                'settlement_date' => now()->toDateString(),
            ])
            ->assertRedirect(route('admin.finance.index'));

        $settlement = DeliverySettlement::query()->sole();
        $balance = app(DeliveryBalance::class)->for($deliveryUser, 'CDF');
        $this->assertSame('25.00', $balance['due']);
        $this->assertSame('0.00', $balance['paid']);
        $this->assertSame('20.00', $balance['reserved']);
        $this->assertSame('5.00', $balance['available']);

        $this->actingAs($admin)
            ->post(route('admin.finance.delivery-settlements.store'), [
                'delivery_user_id' => $deliveryUser->id,
                'amount' => '5.00',
                'currency' => 'CDF',
                'payment_method' => 'Cash',
                'reference' => 'DRIVER-SETTLEMENT-001',
                'settlement_date' => now()->toDateString(),
            ])
            ->assertSessionHasErrors('reference');

        $this->actingAs($admin)
            ->post(route('admin.finance.delivery-settlements.store'), [
                'delivery_user_id' => $deliveryUser->id,
                'amount' => '6.00',
                'currency' => 'CDF',
                'payment_method' => 'Cash',
                'reference' => 'DRIVER-SETTLEMENT-002',
                'settlement_date' => now()->toDateString(),
            ])
            ->assertSessionHasErrors('amount');

        $this->actingAs($admin)
            ->patch(route('admin.finance.delivery-settlements.update', $settlement), [
                'status' => DeliverySettlement::STATUS_PAID,
            ])
            ->assertRedirect(route('admin.finance.index'));
        $this->assertNotNull($settlement->fresh()->processed_at);
        $this->actingAs($admin)
            ->patch(route('admin.finance.delivery-settlements.update', $settlement), [
                'status' => DeliverySettlement::STATUS_PAID,
            ])
            ->assertConflict();

        $balance = app(DeliveryBalance::class)->for($deliveryUser, 'CDF');
        $this->assertSame('5.00', $balance['due']);
        $this->assertSame('20.00', $balance['paid']);
        $this->assertSame('0.00', $balance['reserved']);
        $this->assertSame('5.00', $balance['available']);
        $totals = app(FinanceOverview::class)->totals()->get('CDF');
        $this->assertSame('5.00', $totals['delivery_due']);
        $this->assertSame('20.00', $totals['delivery_paid']);
        $this->assertSame('0.00', $totals['pending_delivery_settlements']);
    }

    public function test_full_refund_does_not_remove_a_validated_delivery_person_earning(): void
    {
        $this->seed(RolePermissionSeeder::class);
        [$order] = $this->createPaidOrder('100.00', '25.00', Order::STATUS_COMPLETED);
        app(OrderFinancialSnapshotService::class)->record($order, '25.00', '125.00', '10.00');
        $deliveryUser = User::factory()->create()->assignRole('delivery');
        $order->update(['assigned_delivery_user_id' => $deliveryUser->id]);
        $order->deliveryFeeEarning()->create([
            'delivery_user_id' => $deliveryUser->id,
            'validated_by' => $order->user_id,
            'amount' => '25.00',
            'currency' => 'CDF',
            'validated_at' => now(),
        ]);
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('super_admin');
        $refundIdempotencyKey = (string) Str::uuid();

        $this->actingAs($admin)
            ->post(route('admin.finance.refunds.store', $order), [
                'idempotency_key' => $refundIdempotencyKey,
                'item_amount' => '100.00',
                'delivery_amount' => '25.00',
                'reason' => 'Full refund after validated delivery',
            ])
            ->assertRedirect(route('admin.finance.index'));

        $refund = $order->refunds()->sole();
        $this->actingAs($admin)
            ->patch(route('admin.finance.refunds.update', $refund), [
                'status' => OrderRefund::STATUS_REFUNDED,
                'payment_method' => 'Manual mobile money',
                'reference' => 'FULL-REFUND-DELIVERY-001',
            ])
            ->assertRedirect(route('admin.finance.index'));

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame('25.00', app(DeliveryBalance::class)->for($deliveryUser, 'CDF')['due']);
    }

    /**
     * @return array{Order, Vendor}
     */
    private function createPaidOrder(string $subtotal, string $fee, string $status): array
    {
        $customer = User::factory()->create();
        $vendor = Vendor::factory()->create(['status' => Vendor::STATUS_ACTIVE]);
        $store = Store::create([
            'vendor_id' => $vendor->id,
            'name' => 'Ledger store',
            'slug' => 'ledger-store-'.Str::lower(Str::random(8)),
            'status' => Store::STATUS_ACTIVE,
        ]);
        $order = Order::create([
            'order_number' => 'SM-LEDGER-'.Str::upper(Str::random(8)),
            'user_id' => $customer->id,
            'store_id' => $store->id,
            'store_name' => $store->name,
            'customer_name' => $customer->name,
            'customer_phone' => '+243900000000',
            'delivery_address' => '',
            'delivery_method' => 'delivery',
            'payment_method' => 'cinetpay',
            'delivery_fee' => $fee,
            'status' => $status,
            'currency' => 'CDF',
            'subtotal' => $subtotal,
            'total' => Money::sum([$subtotal, $fee]),
        ]);
        $order->payments()->create([
            'user_id' => $customer->id,
            'provider' => 'cinetpay',
            'payment_method' => 'OM_CD',
            'merchant_transaction_id' => 'SM-'.Str::upper(Str::random(20)),
            'provider_transaction_id' => 'PROVIDER-'.Str::upper(Str::random(12)),
            'idempotency_key' => (string) Str::uuid(),
            'amount' => $order->total,
            'currency' => 'CDF',
            'status' => Payment::STATUS_SUCCEEDED,
            'verified_at' => now(),
        ]);

        return [$order, $vendor];
    }
}
