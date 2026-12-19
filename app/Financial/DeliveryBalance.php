<?php

namespace App\Financial;

use App\Models\DeliverySettlement;
use App\Models\User;
use App\Support\Money;

class DeliveryBalance
{
    /**
     * @return array{earned: string, paid: string, reserved: string, due: string, available: string}
     */
    public function for(User $deliveryUser, string $currency): array
    {
        $earnedAmounts = $deliveryUser->deliveryEarnings()
            ->where('currency', $currency)
            ->pluck('amount')
            ->all();
        $paidAmounts = $deliveryUser->deliverySettlements()
            ->where('currency', $currency)
            ->where('status', DeliverySettlement::STATUS_PAID)
            ->pluck('amount')
            ->all();
        $reservedAmounts = $deliveryUser->deliverySettlements()
            ->where('currency', $currency)
            ->where('status', DeliverySettlement::STATUS_PENDING)
            ->pluck('amount')
            ->all();
        $earned = Money::sum($earnedAmounts) ?? '0.00';
        $paid = Money::sum($paidAmounts) ?? '0.00';
        $reserved = Money::sum($reservedAmounts) ?? '0.00';

        return [
            'earned' => $earned,
            'paid' => $paid,
            'reserved' => $reserved,
            'due' => Money::net($earnedAmounts, $paidAmounts),
            'available' => Money::net($earnedAmounts, array_merge($paidAmounts, $reservedAmounts)),
        ];
    }
}
