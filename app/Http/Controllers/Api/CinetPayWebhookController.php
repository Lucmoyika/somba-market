<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Payments\PaymentGatewayManager;
use App\Payments\PaymentStatusUpdater;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CinetPayWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        PaymentGatewayManager $gateways,
        PaymentStatusUpdater $statusUpdater,
    ): Response {
        $validated = $request->validate([
            'transaction_id' => ['required', 'string', 'max:255'],
            'notify_token' => ['required', 'string', 'max:255'],
        ]);
        $payment = Payment::query()
            ->where('provider', 'cinetpay')
            ->where('provider_transaction_id', $validated['transaction_id'])
            ->firstOrFail();
        $expectedToken = $payment->notify_token;

        abort_unless(
            is_string($expectedToken)
                && hash_equals($expectedToken, $validated['notify_token']),
            401,
        );

        $statusUpdater->refresh($payment, $gateways);

        return response()->noContent();
    }
}
