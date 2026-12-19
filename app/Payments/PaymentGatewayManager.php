<?php

namespace App\Payments;

use App\Payments\CinetPay\CinetPayGateway;
use InvalidArgumentException;

class PaymentGatewayManager
{
    public function for(string $provider): PaymentGateway
    {
        return match ($provider) {
            'cinetpay' => app(CinetPayGateway::class),
            default => throw new InvalidArgumentException("Unsupported payment provider [{$provider}]."),
        };
    }
}
