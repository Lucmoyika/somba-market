<?php

namespace App\Payments;

final readonly class PaymentCheckout
{
    public function __construct(
        public string $providerTransactionId,
        public string $notifyToken,
        public string $paymentUrl,
    ) {}
}
