<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Financial\FinanceOverview;
use App\Financial\DeliveryBalance;
use App\Financial\VendorBalance;
use App\Http\Controllers\Controller;
use App\Models\DeliveryFeeEarning;
use App\Models\DeliverySettlement;
use App\Models\Order;
use App\Models\OrderFinancialSnapshot;
use App\Models\OrderRefund;
use App\Models\Vendor;
use App\Models\VendorSettlement;
use App\Models\User;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class FinanceController extends Controller
{
    public function index(
        FinanceOverview $overview,
        VendorBalance $balances,
        DeliveryBalance $deliveryBalances,
    ): View {
        $vendors = Vendor::query()
            ->where('is_demo', false)
            ->with('stores')
            ->orderBy('name')
            ->get()
            ->map(function (Vendor $vendor) use ($balances): Vendor {
                $vendor->setAttribute('financial_balances', [
                    'CDF' => $balances->for($vendor, 'CDF'),
                    'USD' => $balances->for($vendor, 'USD'),
                ]);

                return $vendor;
            });
        $deliveryUsers = User::role('delivery')
            ->orderBy('name')
            ->get()
            ->map(function (User $deliveryUser) use ($deliveryBalances): User {
                $deliveryUser->setAttribute('financial_balances', [
                    'CDF' => $deliveryBalances->for($deliveryUser, 'CDF'),
                    'USD' => $deliveryBalances->for($deliveryUser, 'USD'),
                ]);

                return $deliveryUser;
            });
        $orders = Order::query()
            ->whereHas('payments', fn ($query) => $query->where('status', 'succeeded'))
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->with(['store', 'latestFinancialSnapshot', 'latestPayment'])
            ->latest()
            ->limit(30)
            ->get();
        $settlements = VendorSettlement::query()
            ->with(['vendor', 'creator', 'processor'])
            ->latest()
            ->limit(50)
            ->get();
        $deliveryEarnings = DeliveryFeeEarning::query()
            ->with(['deliveryUser', 'order', 'validator'])
            ->latest('validated_at')
            ->limit(50)
            ->get();
        $deliverySettlements = DeliverySettlement::query()
            ->with(['deliveryUser', 'creator', 'processor'])
            ->latest()
            ->limit(50)
            ->get();
        $refunds = OrderRefund::query()
            ->with(['order', 'payment', 'order.store'])
            ->latest()
            ->limit(50)
            ->get();

        return view('super-admin.finance.index', [
            'totals' => $overview->totals(),
            'vendors' => $vendors,
            'deliveryUsers' => $deliveryUsers,
            'orders' => $orders,
            'settlements' => $settlements,
            'deliveryEarnings' => $deliveryEarnings,
            'deliverySettlements' => $deliverySettlements,
            'refunds' => $refunds,
        ]);
    }

    public function createDeliverySettlement(Request $request, DeliveryBalance $balances): RedirectResponse
    {
        $validated = $request->validate([
            'delivery_user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99', 'decimal:0,2'],
            'currency' => ['required', Rule::in(['CDF', 'USD'])],
            'payment_method' => ['required', 'string', 'max:50'],
            'reference' => ['required', 'string', 'max:120', Rule::unique('delivery_settlements', 'reference')],
            'settlement_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $validated, $balances): void {
            $deliveryUser = User::query()
                ->whereKey($validated['delivery_user_id'])
                ->lockForUpdate()
                ->firstOrFail();
            if (! $deliveryUser->hasRole('delivery')) {
                throw ValidationException::withMessages([
                    'delivery_user_id' => __('Choose a user with the delivery role.'),
                ]);
            }
            $balance = $balances->for($deliveryUser, $validated['currency']);

            if (! Money::isAtLeast($balance['available'], $validated['amount'])) {
                throw ValidationException::withMessages([
                    'amount' => __('The requested settlement exceeds the delivery amount available for manual payment.'),
                ]);
            }

            $settlement = $deliveryUser->deliverySettlements()->create([
                'created_by' => $request->user()->id,
                'amount' => $validated['amount'],
                'currency' => $validated['currency'],
                'payment_method' => $validated['payment_method'],
                'reference' => $validated['reference'],
                'status' => DeliverySettlement::STATUS_PENDING,
                'settlement_date' => $validated['settlement_date'],
                'note' => $validated['note'] ?? null,
            ]);

            $this->audit($request, 'delivery_settlement', $settlement->id, 'created', [
                'delivery_user_id' => $deliveryUser->id,
                'amount' => $settlement->amount,
                'currency' => $settlement->currency,
                'reference' => $settlement->reference,
                'status' => $settlement->status,
            ]);
        });

        return to_route('admin.finance.index')->with('status', __('Manual delivery settlement recorded as pending.'));
    }

    public function updateDeliverySettlement(Request $request, DeliverySettlement $settlement): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([DeliverySettlement::STATUS_PAID, DeliverySettlement::STATUS_CANCELLED])],
        ]);

        DB::transaction(function () use ($request, $settlement, $validated): void {
            $settlement = DeliverySettlement::query()
                ->whereKey($settlement->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($settlement->status !== DeliverySettlement::STATUS_PENDING) {
                throw new HttpException(409, __('This delivery settlement has already been processed.'));
            }

            $previous = $settlement->status;
            $settlement->update([
                'status' => $validated['status'],
                'processed_by' => $request->user()->id,
                'processed_at' => now(),
            ]);
            $this->audit($request, 'delivery_settlement', $settlement->id, 'status_changed', [
                'from' => $previous,
                'to' => $settlement->status,
            ]);
        });

        return to_route('admin.finance.index')->with('status', __('Manual delivery settlement status updated.'));
    }

    public function createSettlement(Request $request, VendorBalance $balances): RedirectResponse
    {
        $validated = $request->validate([
            'vendor_id' => ['required', 'integer', Rule::exists('vendors', 'id')->where('is_demo', 0)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99', 'decimal:0,2'],
            'currency' => ['required', Rule::in(['CDF', 'USD'])],
            'payment_method' => ['required', 'string', 'max:50'],
            'reference' => ['required', 'string', 'max:120', Rule::unique('vendor_settlements', 'reference')],
            'settlement_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $validated, $balances): void {
            $vendor = Vendor::query()->whereKey($validated['vendor_id'])->lockForUpdate()->firstOrFail();
            $balance = $balances->for($vendor, $validated['currency']);

            if (! Money::isAtLeast($balance['available'], $validated['amount'])) {
                throw ValidationException::withMessages([
                    'amount' => __('The requested settlement exceeds the vendor amount available for manual payment.'),
                ]);
            }

            $settlement = $vendor->settlements()->create([
                'created_by' => $request->user()->id,
                'amount' => $validated['amount'],
                'currency' => $validated['currency'],
                'payment_method' => $validated['payment_method'],
                'reference' => $validated['reference'],
                'status' => VendorSettlement::STATUS_PENDING,
                'settlement_date' => $validated['settlement_date'],
                'note' => $validated['note'] ?? null,
            ]);

            $this->audit($request, 'vendor_settlement', $settlement->id, 'created', [
                'amount' => $settlement->amount,
                'currency' => $settlement->currency,
                'reference' => $settlement->reference,
                'status' => $settlement->status,
            ]);
        });

        return to_route('admin.finance.index')->with('status', __('Manual vendor settlement recorded as pending.'));
    }

    public function updateSettlement(Request $request, VendorSettlement $settlement): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([VendorSettlement::STATUS_PAID, VendorSettlement::STATUS_CANCELLED])],
        ]);

        DB::transaction(function () use ($request, $settlement, $validated): void {
            $settlement = VendorSettlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if ($settlement->status !== VendorSettlement::STATUS_PENDING) {
                throw new HttpException(409, __('This settlement has already been processed.'));
            }

            $previous = $settlement->status;
            $settlement->update([
                'status' => $validated['status'],
                'processed_by' => $request->user()->id,
                'processed_at' => now(),
            ]);
            $this->audit($request, 'vendor_settlement', $settlement->id, 'status_changed', [
                'from' => $previous,
                'to' => $settlement->status,
            ]);
        });

        return to_route('admin.finance.index')->with('status', __('Manual settlement status updated.'));
    }

    public function createRefund(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'item_amount' => ['required', 'numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2'],
            'delivery_amount' => ['required', 'numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $order, $validated): void {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $existing = OrderRefund::query()
                ->where('idempotency_key', $validated['idempotency_key'])
                ->first();

            if ($existing !== null) {
                if ($existing->order_id !== $order->id) {
                    throw ValidationException::withMessages([
                        'idempotency_key' => __('This refund request key has already been used for another order.'),
                    ]);
                }

                return;
            }

            $payment = $order->payments()
                ->where('status', 'succeeded')
                ->latest()
                ->lockForUpdate()
                ->firstOrFail();
            $snapshot = $order->latestFinancialSnapshot()->first();

            if ($snapshot === null || $snapshot->commission_rate === null) {
                throw ValidationException::withMessages([
                    'refund' => __('A complete financial snapshot is required before recording a refund.'),
                ]);
            }

            $itemAmount = (string) $validated['item_amount'];
            $deliveryAmount = (string) $validated['delivery_amount'];
            $refundAmount = Money::sum([$itemAmount, $deliveryAmount]);

            if ($refundAmount === null || Money::minorUnits($refundAmount) === 0) {
                throw ValidationException::withMessages([
                    'item_amount' => __('Enter a refund greater than zero.'),
                ]);
            }

            $existingRefunds = $order->refunds()
                ->whereIn('status', [OrderRefund::STATUS_PENDING, OrderRefund::STATUS_REFUNDED])
                ->get();

            if ($existingRefunds->contains('status', OrderRefund::STATUS_PENDING)) {
                throw new HttpException(409, __('Resolve the pending refund before creating another one.'));
            }

            $refundedItems = Money::sum(array_merge(
                $existingRefunds->pluck('item_amount')->all(),
                [$itemAmount],
            ));
            $refundedDelivery = Money::sum(array_merge(
                $existingRefunds->pluck('delivery_amount')->all(),
                [$deliveryAmount],
            ));
            $refundedTotal = Money::sum(array_merge(
                $existingRefunds->pluck('amount')->all(),
                [$refundAmount],
            ));

            if ($refundedItems === null
                || $refundedDelivery === null
                || $refundedTotal === null
                || ! Money::isAtLeast($snapshot->item_subtotal, $refundedItems)
                || ! Money::isAtLeast($snapshot->delivery_fee ?? '0.00', $refundedDelivery)
                || ! Money::isAtLeast($payment->amount, $refundedTotal)) {
                throw ValidationException::withMessages([
                    'item_amount' => __('Refund amounts cannot exceed the remaining paid order balance.'),
                ]);
            }

            $targetCommissionReversal = Money::percentage(
                $refundedItems,
                $snapshot->commission_rate,
            );
            $previousCommissionReversal = Money::sum($existingRefunds->pluck('commission_reversal')->all()) ?? '0.00';
            $commissionReversal = Money::subtract($targetCommissionReversal, $previousCommissionReversal);
            $sellerReversal = Money::subtract($itemAmount, $commissionReversal);
            $refund = $order->refunds()->create([
                'payment_id' => $payment->id,
                'created_by' => $request->user()->id,
                'idempotency_key' => $validated['idempotency_key'],
                'amount' => $refundAmount,
                'item_amount' => $itemAmount,
                'delivery_amount' => $deliveryAmount,
                'commission_reversal' => $commissionReversal,
                'seller_reversal' => $sellerReversal,
                'currency' => $snapshot->currency,
                'status' => OrderRefund::STATUS_PENDING,
                'reason' => $validated['reason'],
            ]);

            $this->audit($request, 'order_refund', $refund->id, 'created', [
                'amount' => $refund->amount,
                'commission_reversal' => $refund->commission_reversal,
                'seller_reversal' => $refund->seller_reversal,
                'status' => $refund->status,
            ]);
        });

        return to_route('admin.finance.index')->with('status', __('Refund recorded as pending manual processing.'));
    }

    public function updateRefund(Request $request, OrderRefund $refund): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([OrderRefund::STATUS_REFUNDED, OrderRefund::STATUS_CANCELLED])],
            'payment_method' => ['required_if:status,refunded', 'nullable', 'string', 'max:50'],
            'reference' => [
                'required_if:status,refunded',
                'nullable',
                'string',
                'max:120',
                Rule::unique('order_refunds', 'reference'),
            ],
        ]);

        DB::transaction(function () use ($request, $refund, $validated): void {
            $refund = OrderRefund::query()->whereKey($refund->id)->lockForUpdate()->firstOrFail();
            $order = Order::query()->whereKey($refund->order_id)->lockForUpdate()->firstOrFail();

            if ($refund->status !== OrderRefund::STATUS_PENDING) {
                throw new HttpException(409, __('This refund has already been processed.'));
            }

            $previous = $refund->status;
            $refund->update([
                'status' => $validated['status'],
                'payment_method' => $validated['status'] === OrderRefund::STATUS_REFUNDED
                    ? $validated['payment_method']
                    : null,
                'reference' => $validated['status'] === OrderRefund::STATUS_REFUNDED
                    ? $validated['reference']
                    : null,
                'processed_by' => $request->user()->id,
                'processed_at' => now(),
            ]);

            if ($refund->status === OrderRefund::STATUS_REFUNDED) {
                $refundedTotal = Money::sum(
                    $order->refunds()
                        ->where('status', OrderRefund::STATUS_REFUNDED)
                        ->pluck('amount')
                        ->all()
                ) ?? '0.00';

                if (Money::isAtLeast($refundedTotal, $refund->payment->amount)) {
                    $order->update(['status' => Order::STATUS_CANCELLED]);
                }
            }

            $this->audit($request, 'order_refund', $refund->id, 'status_changed', [
                'from' => $previous,
                'to' => $refund->status,
                'payment_method' => $refund->payment_method,
                'reference' => $refund->reference,
            ]);
        });

        return to_route('admin.finance.index')->with('status', __('Refund status updated. No payment-provider transfer was initiated.'));
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function audit(Request $request, string $type, int $id, string $action, array $changes): void
    {
        DB::table('financial_audit_entries')->insert([
            'actor_id' => $request->user()->id,
            'subject_type' => $type,
            'subject_id' => $id,
            'action' => $action,
            'changes' => json_encode($changes, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}
