<?php

namespace App\Financial;

use App\Models\OrderFinancialSnapshot;
use App\Models\OrderRefund;
use App\Models\DeliveryFeeEarning;
use App\Models\DeliverySettlement;
use App\Models\Payment;
use App\Models\VendorSettlement;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use OverflowException;

class FinanceOverview
{
    /**
     * @return Collection<string, array{client_payments: string, platform_commission: string, seller_due: string, seller_paid: string, pending_settlements: string, delivery_due: string, delivery_paid: string, pending_delivery_settlements: string}>
     */
    public function totals(): Collection
    {
        $latestSnapshotIds = DB::table('order_financial_snapshots')
            ->selectRaw('MAX(id)')
            ->groupBy('order_id');

        $currencies = Payment::query()
            ->where('status', Payment::STATUS_SUCCEEDED)
            ->distinct()
            ->pluck('currency')
            ->merge(
                OrderFinancialSnapshot::query()
                    ->whereIn('id', $latestSnapshotIds)
                    ->whereNotNull('commission_amount')
                    ->distinct()
                    ->pluck('currency')
            )
            ->merge(VendorSettlement::query()->distinct()->pluck('currency'))
            ->merge(DeliveryFeeEarning::query()->distinct()->pluck('currency'))
            ->merge(DeliverySettlement::query()->distinct()->pluck('currency'))
            ->unique()
            ->values();

        return $currencies->mapWithKeys(function (string $currency) use ($latestSnapshotIds): array {
            $paidOrder = fn ($query) => $query
                ->where('status', '!=', 'cancelled')
                ->whereHas('payments', fn ($payments) => $payments->where('status', Payment::STATUS_SUCCEEDED));
            $completedPaidOrder = fn ($query) => $query
                ->where('status', 'completed')
                ->whereHas('payments', fn ($payments) => $payments->where('status', Payment::STATUS_SUCCEEDED));
            $latestFinance = OrderFinancialSnapshot::query()
                ->whereIn('id', $latestSnapshotIds)
                ->where('currency', $currency);

            $commission = (clone $latestFinance)
                ->whereNotNull('commission_amount')
                ->whereHas('order', $paidOrder)
                ->pluck('commission_amount')
                ->all();
            $sellerEarnings = (clone $latestFinance)
                ->whereNotNull('item_subtotal')
                ->whereNotNull('commission_amount')
                ->whereHas('order', $completedPaidOrder)
                ->get(['item_subtotal', 'commission_amount'])
                ->map(fn (OrderFinancialSnapshot $snapshot): string => Money::subtract(
                    $snapshot->item_subtotal,
                    $snapshot->commission_amount,
                ))
                ->all();
            $processedRefunds = OrderRefund::query()
                ->where('currency', $currency)
                ->where('status', OrderRefund::STATUS_REFUNDED)
                ->whereHas('order', $paidOrder)
                ->get(['commission_reversal', 'item_amount']);
            $clientPayments = Payment::query()
                ->where('currency', $currency)
                ->where('status', Payment::STATUS_SUCCEEDED)
                ->pluck('amount')
                ->all();
            $paidSettlements = VendorSettlement::query()
                ->where('currency', $currency)
                ->where('status', VendorSettlement::STATUS_PAID)
                ->pluck('amount')
                ->all();
            $pendingSettlements = VendorSettlement::query()
                ->where('currency', $currency)
                ->where('status', VendorSettlement::STATUS_PENDING)
                ->pluck('amount')
                ->all();
            $deliveryEarnings = DeliveryFeeEarning::query()
                ->where('currency', $currency)
                ->pluck('amount')
                ->all();
            $paidDeliverySettlements = DeliverySettlement::query()
                ->where('currency', $currency)
                ->where('status', DeliverySettlement::STATUS_PAID)
                ->pluck('amount')
                ->all();
            $pendingDeliverySettlements = DeliverySettlement::query()
                ->where('currency', $currency)
                ->where('status', DeliverySettlement::STATUS_PENDING)
                ->pluck('amount')
                ->all();

            $commissionReversals = $processedRefunds->pluck('commission_reversal')->all();
            $sellerReversals = $processedRefunds
                ->map(fn (OrderRefund $refund): string => Money::subtract($refund->item_amount, $refund->commission_reversal))
                ->all();

            return [$currency => [
                'client_payments' => $this->sum($clientPayments),
                'platform_commission' => Money::net($commission, $commissionReversals),
                'seller_due' => Money::net(
                    $sellerEarnings,
                    array_merge($sellerReversals, $paidSettlements),
                ),
                'seller_paid' => $this->sum($paidSettlements),
                'pending_settlements' => $this->sum($pendingSettlements),
                'delivery_due' => Money::net($deliveryEarnings, $paidDeliverySettlements),
                'delivery_paid' => $this->sum($paidDeliverySettlements),
                'pending_delivery_settlements' => $this->sum($pendingDeliverySettlements),
            ]];
        });
    }

    /**
     * @param  iterable<string>  $amounts
     */
    private function sum(iterable $amounts): string
    {
        return Money::sum($amounts) ?? throw new OverflowException('Financial totals exceed the supported money range.');
    }
}
