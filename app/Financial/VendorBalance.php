<?php

namespace App\Financial;

use App\Models\OrderFinancialSnapshot;
use App\Models\OrderRefund;
use App\Models\Vendor;
use App\Models\VendorSettlement;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class VendorBalance
{
    /**
     * @return array{earned: string, refunded: string, paid: string, reserved: string, due: string, available: string}
     */
    public function for(Vendor $vendor, string $currency): array
    {
        $latestSnapshotIds = DB::table('order_financial_snapshots')
            ->selectRaw('MAX(id)')
            ->groupBy('order_id');

        $paidCompletedOrder = fn ($query) => $query
            ->whereIn('store_id', $vendor->stores()->select('id'))
            ->where('status', 'completed')
            ->whereHas('payments', fn ($payments) => $payments->where('status', 'succeeded'));

        $earnedSnapshots = OrderFinancialSnapshot::query()
            ->whereIn('id', $latestSnapshotIds)
            ->where('currency', $currency)
            ->whereNotNull('item_subtotal')
            ->whereNotNull('commission_amount')
            ->whereHas('order', $paidCompletedOrder)
            ->get(['item_subtotal', 'commission_amount']);
        $earnedAmounts = $earnedSnapshots
            ->map(fn (OrderFinancialSnapshot $snapshot): string => Money::subtract(
                $snapshot->item_subtotal,
                $snapshot->commission_amount,
            ))
            ->all();

        $refunds = OrderRefund::query()
            ->where('currency', $currency)
            ->whereIn('status', [OrderRefund::STATUS_PENDING, OrderRefund::STATUS_REFUNDED])
            ->whereHas('order', $paidCompletedOrder)
            ->get(['status', 'item_amount', 'commission_reversal']);

        $paidAmounts = $vendor->settlements()
            ->where('currency', $currency)
            ->where('status', VendorSettlement::STATUS_PAID)
            ->pluck('amount')
            ->all();
        $reservedAmounts = $vendor->settlements()
            ->where('currency', $currency)
            ->where('status', VendorSettlement::STATUS_PENDING)
            ->pluck('amount')
            ->all();

        $earned = Money::sum($earnedAmounts) ?? '0.00';
        $refunded = $refunds
            ->where('status', OrderRefund::STATUS_REFUNDED)
            ->map(fn (OrderRefund $refund): string => Money::subtract($refund->item_amount, $refund->commission_reversal))
            ->all();
        $pendingRefunds = $refunds
            ->where('status', OrderRefund::STATUS_PENDING)
            ->map(fn (OrderRefund $refund): string => Money::subtract($refund->item_amount, $refund->commission_reversal))
            ->all();
        $paid = Money::sum($paidAmounts) ?? '0.00';
        $reserved = Money::sum($reservedAmounts) ?? '0.00';

        return [
            'earned' => $earned,
            'refunded' => Money::sum($refunded) ?? '0.00',
            'paid' => $paid,
            'reserved' => $reserved,
            'due' => Money::net($earnedAmounts, array_merge($refunded, $paidAmounts)),
            'available' => Money::net(
                $earnedAmounts,
                array_merge($refunded, $pendingRefunds, $paidAmounts, $reservedAmounts),
            ),
        ];
    }
}
