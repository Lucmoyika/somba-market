<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\Payment;

interface PaymentGateway
{
    public function createCheckout(Payment $payment, Order $order, string $phoneNumber): PaymentCheckout;

    public function verify(Payment $payment): PaymentVerification;
}
