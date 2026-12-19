<?php

namespace App\Payments\CinetPay;

use App\Models\Order;
use App\Models\Payment;
use App\Payments\PaymentCheckout;
use App\Payments\PaymentGateway;
use App\Payments\PaymentGatewayException;
use App\Payments\PaymentVerification;
use App\Support\Money;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class CinetPayGateway implements PaymentGateway
{
    private const SANDBOX_URL = 'https://api.cinetpay.net';

    private const COUNTRY = 'CD';

    public function createCheckout(Payment $payment, Order $order, string $phoneNumber): PaymentCheckout
    {
        $response = $this->request('POST', '/v1/payment', [
            'currency' => $payment->currency,
            'merchant_transaction_id' => $payment->merchant_transaction_id,
            'amount' => $this->amountForApi($payment->amount),
            'lang' => app()->getLocale() === 'fr' ? 'fr' : 'en',
            'designation' => __('Order :number', ['number' => $order->order_number]),
            'client_email' => $payment->user->email,
            'client_first_name' => $this->firstName($order->customer_name),
            'client_last_name' => $this->lastName($order->customer_name),
            'client_phone_number' => $phoneNumber,
            'success_url' => route('customer.payments.return', $payment, true),
            'failed_url' => route('customer.payments.return', $payment, true),
            'notify_url' => route('webhooks.cinetpay', [], true),
            'channel' => 'PUSH',
            'payment_method' => $payment->payment_method,
        ]);

        $providerTransactionId = $response['transaction_id'] ?? null;
        $notifyToken = $response['notify_token'] ?? null;
        $paymentUrl = $response['payment_url'] ?? null;

        if (! is_string($providerTransactionId)
            || $providerTransactionId === ''
            || ! is_string($notifyToken)
            || $notifyToken === ''
            || ! is_string($paymentUrl)
            || ! $this->isSandboxPaymentUrl($paymentUrl)) {
            throw new PaymentGatewayException('CinetPay returned an invalid sandbox checkout response.');
        }

        return new PaymentCheckout($providerTransactionId, $notifyToken, $paymentUrl);
    }

    public function verify(Payment $payment): PaymentVerification
    {
        if (! is_string($payment->provider_transaction_id) || $payment->provider_transaction_id === '') {
            throw new PaymentGatewayException('The payment has no CinetPay transaction reference.');
        }

        $response = $this->request(
            'GET',
            '/v1/payment/'.rawurlencode($payment->provider_transaction_id),
        );

        $merchantTransactionId = $response['merchant_transaction_id'] ?? null;
        $providerTransactionId = $response['transaction_id'] ?? null;
        $status = $response['status'] ?? null;

        if (! is_string($merchantTransactionId)
            || ! is_string($providerTransactionId)
            || ! is_string($status)) {
            throw new PaymentGatewayException('CinetPay returned an invalid payment status response.');
        }

        return new PaymentVerification(
            strtoupper($status),
            $merchantTransactionId,
            $providerTransactionId,
            isset($response['amount']) ? (string) $response['amount'] : null,
            isset($response['currency']) ? (string) $response['currency'] : null,
        );
    }

    private function request(string $method, string $path, ?array $payload = null): array
    {
        $apiKey = config('services.cinetpay.api_key');
        $apiPassword = config('services.cinetpay.api_password');

        if (! is_string($apiKey) || ! str_starts_with($apiKey, 'sk_test_')
            || ! is_string($apiPassword) || $apiPassword === '') {
            throw new PaymentGatewayException('CinetPay sandbox credentials are missing or are not test credentials.');
        }

        try {
            $token = Cache::remember('payments.cinetpay.cd.access-token', now()->addHours(23), function () use ($apiKey, $apiPassword): string {
                $response = Http::baseUrl(self::SANDBOX_URL)
                    ->acceptJson()
                    ->asJson()
                    ->timeout(15)
                    ->post('/v1/oauth/login', [
                        'api_key' => $apiKey,
                        'api_password' => $apiPassword,
                    ]);
                $data = $response->json();

                if (! $response->successful()
                    || ! is_array($data)
                    || ! is_string($data['access_token'] ?? null)
                    || $data['access_token'] === '') {
                    throw new PaymentGatewayException('CinetPay sandbox authentication failed.');
                }

                return $data['access_token'];
            });

            $request = Http::baseUrl(self::SANDBOX_URL)
                ->acceptJson()
                ->asJson()
                ->withToken($token)
                ->timeout(15);
            $response = $method === 'GET'
                ? $request->get($path)
                : $request->post($path, $payload ?? []);
            $data = $response->json();

            if (! $response->successful() || ! is_array($data)) {
                throw new PaymentGatewayException('CinetPay sandbox request failed.');
            }

            return $data;
        } catch (ConnectionException $exception) {
            throw new PaymentGatewayException('CinetPay sandbox is unreachable.', previous: $exception);
        }
    }

    private function amountForApi(string $amount): int
    {
        $minorUnits = Money::minorUnits($amount);

        if ($minorUnits % 100 !== 0) {
            throw new PaymentGatewayException('CinetPay sandbox payments require a whole-unit amount.');
        }

        $units = intdiv($minorUnits, 100);

        if ($units < 100 || $units > 2_500_000) {
            throw new PaymentGatewayException('The order total is outside CinetPay sandbox payment limits.');
        }

        return $units;
    }

    private function isSandboxPaymentUrl(string $url): bool
    {
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');

        return ($parts['scheme'] ?? null) === 'https'
            && ($host === 'cinetpay.net' || str_ends_with($host, '.cinetpay.net'));
    }

    private function firstName(string $name): string
    {
        return Str::of(trim($name))->explode(' ')->first() ?: 'Client';
    }

    private function lastName(string $name): string
    {
        $parts = Str::of(trim($name))->explode(' ')->filter()->values();

        return $parts->count() > 1 ? $parts->slice(1)->implode(' ') : 'Client';
    }
}
