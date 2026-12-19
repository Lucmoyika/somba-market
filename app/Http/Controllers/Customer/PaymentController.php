<?php

namespace App\Http\Controllers\Customer;

use App\Financial\OrderFinancialSnapshotService;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Payments\PaymentGatewayException;
use App\Payments\PaymentGatewayManager;
use App\Payments\PaymentStatusUpdater;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function store(
        Request $request,
        Order $order,
        PaymentGatewayManager $gateways,
        OrderFinancialSnapshotService $financialSnapshots,
    ): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'in:OM_CD,AIRTEL_CD,MPESA_CD'],
            'payment_phone' => ['required', 'regex:/^\+243[0-9]{9}$/'],
        ]);

        $payment = DB::transaction(function () use ($request, $order, $validated, $financialSnapshots): Payment {
            $order = $request->user()->orders()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($order->status, [
                Order::STATUS_CONFIRMED,
                Order::STATUS_PREPARING,
                Order::STATUS_READY_FOR_PICKUP,
            ], true)
                || $order->delivery_fee === null) {
                abort(409, __('The seller must confirm the order and delivery fee before payment.'));
            }

            if ($order->payments()->where('status', Payment::STATUS_SUCCEEDED)->exists()) {
                abort(409, __('This order has already been paid.'));
            }

            $snapshot = $order->latestFinancialSnapshot()->first();
            if ($snapshot === null || $snapshot->commission_rate === null) {
                $financialSnapshots->record($order, $order->delivery_fee, $order->total);
            }

            $activePayment = $order->payments()
                ->whereIn('status', [Payment::STATUS_INITIALIZING, Payment::STATUS_PENDING])
                ->latest()
                ->first();

            if ($activePayment !== null) {
                return $activePayment;
            }

            return $order->payments()->create([
                'user_id' => $request->user()->id,
                'provider' => 'cinetpay',
                'payment_method' => $validated['payment_method'],
                'merchant_transaction_id' => 'SM-'.Str::upper(Str::random(20)),
                'idempotency_key' => (string) Str::uuid(),
                'amount' => $order->total,
                'currency' => $order->currency,
                'status' => Payment::STATUS_INITIALIZING,
            ]);
        });

        if ($payment->payment_url !== null) {
            return redirect()->away($payment->payment_url);
        }

        if ($payment->status !== Payment::STATUS_INITIALIZING) {
            return back()->withErrors([
                'payment' => __('A payment attempt is already being prepared. Refresh this page in a moment.'),
            ]);
        }

        try {
            $checkout = $gateways->for($payment->provider)->createCheckout(
                $payment->loadMissing('user'),
                $payment->order,
                $validated['payment_phone'],
            );
        } catch (PaymentGatewayException $exception) {
            $payment->update(['status' => Payment::STATUS_FAILED]);
            Log::warning('CinetPay sandbox checkout initialization failed.', [
                'payment_id' => $payment->id,
                'reason' => $exception->getMessage(),
            ]);

            return back()->withErrors([
                'payment' => __('Sandbox payment could not be started. Check the CinetPay sandbox configuration and try again.'),
            ]);
        }

        $payment->update([
            'provider_transaction_id' => $checkout->providerTransactionId,
            'notify_token' => $checkout->notifyToken,
            'payment_url' => $checkout->paymentUrl,
            'status' => Payment::STATUS_PENDING,
        ]);
        $payment->order->update(['payment_method' => 'cinetpay']);

        return redirect()->away($checkout->paymentUrl);
    }

    public function return(
        Request $request,
        Payment $payment,
        PaymentGatewayManager $gateways,
        PaymentStatusUpdater $statusUpdater,
    ): RedirectResponse {
        $payment = $request->user()->payments()->whereKey($payment->id)->firstOrFail();
        $payment = $statusUpdater->refresh($payment, $gateways);

        return to_route('customer.orders.show', $payment->order)
            ->with('success', match ($payment->status) {
                Payment::STATUS_SUCCEEDED => __('Payment confirmed by CinetPay.'),
                Payment::STATUS_FAILED => __('The payment was not completed. You can try again.'),
                default => __('Payment is still pending CinetPay verification.'),
            });
    }
}
