<?php

namespace App\Financial;

use App\Models\Order;
use App\Models\OrderFinancialSnapshot;
use App\Models\PlatformSetting;
use App\Support\Money;

class OrderFinancialSnapshotService
{
    public function record(
        Order $order,
        ?string $deliveryFee,
        string $customerTotal,
        ?string $commissionRate = null,
    ): OrderFinancialSnapshot {
        $latest = $order->financialSnapshots()->orderByDesc('version')->first();
        $rate = $commissionRate
            ?? $latest?->commission_rate
            ?? PlatformSetting::values()['commission_rate'];
        $commission = Money::percentage($order->subtotal, (string) $rate);
        return $order->financialSnapshots()->create([
            'version' => ((int) $latest?->version) + 1,
            'currency' => $order->currency,
            'item_subtotal' => $order->subtotal,
            'commission_rate' => $rate,
            'commission_amount' => $commission,
            'seller_net_amount' => Money::subtract($order->subtotal, $commission),
            'delivery_fee' => $deliveryFee,
            'customer_total' => $customerTotal,
        ]);
    }
}
