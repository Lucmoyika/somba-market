<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CinetPayPaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        config([
            'services.cinetpay.api_key' => 'sk_test_local_example',
            'services.cinetpay.api_password' => 'sandbox-password-for-tests',
        ]);

        $this->customer = User::factory()->create()->assignRole('customer');
        $this->order = Order::create([
            'order_number' => 'SM-PAYMENT-001',
            'user_id' => $this->customer->id,
            'store_id' => null,
            'store_name' => 'Test store',
            'customer_name' => $this->customer->name,
            'customer_phone' => '+243900000000',
            'delivery_address' => '',
            'delivery_method' => 'pickup',
            'payment_method' => 'cash',
            'delivery_fee' => '0.00',
            'status' => Order::STATUS_CONFIRMED,
            'currency' => 'CDF',
            'subtotal' => '125.00',
            'total' => '125.00',
        ]);
    }

    public function test_customer_can_start_one_sandbox_payment_attempt_per_order(): void
    {
        $this->fakeCinetPay('PENDING');

        $this->actingAs($this->customer)
            ->post(route('customer.orders.payments.store', $this->order), [
                'payment_method' => 'OM_CD',
                'payment_phone' => '+243900000000',
            ])
            ->assertRedirect('https://pay.cinetpay.net/checkout/test-payment');

        $payment = Payment::query()->sole();

        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
        $this->assertSame('OM_CD', $payment->payment_method);
        $this->assertSame('125.00', $payment->amount);
        $this->assertSame('cinetpay', $this->order->fresh()->payment_method);
        $this->assertNotSame('notify-test-token', DB::table('payments')->value('notify_token'));

        $this->actingAs($this->customer)
            ->post(route('customer.orders.payments.store', $this->order), [
                'payment_method' => 'AIRTEL_CD',
                'payment_phone' => '+243900000000',
            ])
            ->assertRedirect('https://pay.cinetpay.net/checkout/test-payment');

        $this->assertDatabaseCount('payments', 1);
        Http::assertSentCount(2);
        Http::assertSent(fn (ClientRequest $request) => $request->url() === 'https://api.cinetpay.net/v1/payment'
            && $request->data()['amount'] === 125
            && $request->data()['payment_method'] === 'OM_CD'
            && $request->hasHeader('Authorization', 'Bearer sandbox-test-token'));
    }

    public function test_webhook_token_and_server_status_are_required_and_replay_is_idempotent(): void
    {
        $this->fakeCinetPay('SUCCESS');

        $this->actingAs($this->customer)
            ->post(route('customer.orders.payments.store', $this->order), [
                'payment_method' => 'MPESA_CD',
                'payment_phone' => '+243900000000',
            ])
            ->assertRedirect();

        $payment = Payment::query()->sole();

        $this->postJson(route('webhooks.cinetpay'), [
            'transaction_id' => $payment->provider_transaction_id,
            'notify_token' => 'not-the-token',
            'status' => 'SUCCESS',
        ])->assertUnauthorized();

        $payload = [
            'transaction_id' => $payment->provider_transaction_id,
            'notify_token' => 'notify-test-token',
            'status' => 'FAILED',
        ];

        $this->postJson(route('webhooks.cinetpay'), $payload)->assertNoContent();
        $this->postJson(route('webhooks.cinetpay'), $payload)->assertNoContent();

        $this->assertSame(Payment::STATUS_SUCCEEDED, $payment->fresh()->status);
        Http::assertSent(fn (ClientRequest $request) => $request->url() === 'https://api.cinetpay.net/v1/payment/provider-test-transaction'
            && $request->method() === 'GET');
    }

    public function test_customer_return_does_not_trust_a_success_query_parameter(): void
    {
        $this->fakeCinetPay('PENDING');

        $this->actingAs($this->customer)
            ->post(route('customer.orders.payments.store', $this->order), [
                'payment_method' => 'AIRTEL_CD',
                'payment_phone' => '+243900000000',
            ])
            ->assertRedirect();
        $payment = Payment::query()->sole();

        $this->actingAs($this->customer)
            ->get(route('customer.payments.return', $payment).'?status=SUCCESS')
            ->assertRedirect(route('customer.orders.show', $this->order));

        $this->assertSame(Payment::STATUS_PENDING, $payment->fresh()->status);
    }

    public function test_payment_cannot_start_before_the_seller_confirms_the_order(): void
    {
        $this->order->update(['status' => Order::STATUS_PENDING]);

        $this->actingAs($this->customer)
            ->post(route('customer.orders.payments.store', $this->order), [
                'payment_method' => 'OM_CD',
                'payment_phone' => '+243900000000',
            ])
            ->assertConflict();

        $this->assertDatabaseCount('payments', 0);
    }

    private function fakeCinetPay(string $status): void
    {
        Http::fake([
            'api.cinetpay.net/v1/oauth/login' => Http::response([
                'access_token' => 'sandbox-test-token',
                'expires_in' => 86400,
            ]),
            'api.cinetpay.net/v1/payment' => Http::response([
                'code' => 200,
                'transaction_id' => 'provider-test-transaction',
                'notify_token' => 'notify-test-token',
                'payment_url' => 'https://pay.cinetpay.net/checkout/test-payment',
            ], 201),
            'api.cinetpay.net/v1/payment/provider-test-transaction' => function () use ($status) {
                return Http::response([
                    'code' => $status === 'SUCCESS' ? 100 : 2002,
                    'status' => $status,
                    'merchant_transaction_id' => Payment::query()->value('merchant_transaction_id'),
                    'transaction_id' => 'provider-test-transaction',
                    'amount' => 125,
                    'currency' => 'CDF',
                ]);
            },
        ]);
    }
}
