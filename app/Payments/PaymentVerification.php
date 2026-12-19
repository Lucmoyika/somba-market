<?php

namespace App\Payments;

final readonly class PaymentVerification
{
    public function __construct(
        public string $status,
        public string $merchantTransactionId,
        public string $providerTransactionId,
        public ?string $amount = null,
        public ?string $currency = null,
    ) {}
}
