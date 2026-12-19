<?php

namespace App\Payments;

use App\Events\PaymentStatusUpdated;
use App\Models\Payment;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class PaymentStatusUpdater
{
    public function refresh(Payment $payment, PaymentGatewayManager $gateways): Payment
    {
        $verification = $gateways->for($payment->provider)->verify($payment);

        if ($verification->merchantTransactionId !== $payment->merchant_transaction_id
            || $verification->providerTransactionId !== $payment->provider_transaction_id
            || ($verification->currency !== null && $verification->currency !== $payment->currency)
            || ($verification->amount !== null
                && Money::minorUnits($verification->amount) !== Money::minorUnits($payment->amount))) {
            throw new PaymentGatewayException('CinetPay payment verification did not match the stored order payment.');
        }

        [$updatedPayment, $statusChanged] = DB::transaction(function () use ($payment, $verification): array {
            $lockedPayment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status === Payment::STATUS_SUCCEEDED) {
                return [$lockedPayment, false];
            }

            $previousStatus = $lockedPayment->status;
            $status = match ($verification->status) {
                'SUCCESS' => Payment::STATUS_SUCCEEDED,
                'FAILED' => Payment::STATUS_FAILED,
                default => Payment::STATUS_PENDING,
            };

            $lockedPayment->update([
                'status' => $status,
                'verified_at' => in_array($status, [Payment::STATUS_SUCCEEDED, Payment::STATUS_FAILED], true)
                    ? now()
                    : null,
            ]);

            return [$lockedPayment->refresh(), $previousStatus !== $status];
        });

        if ($statusChanged) {
            PaymentStatusUpdated::dispatch($updatedPayment->loadMissing('order'));
        }

        return $updatedPayment;
    }
}
