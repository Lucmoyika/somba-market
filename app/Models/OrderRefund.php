<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class OrderRefund extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_CANCELLED = 'cancelled';

    protected static function booted(): void
    {
        static::updating(function (self $refund): void {
            $allowed = ['status', 'payment_method', 'reference', 'processed_by', 'processed_at', 'updated_at'];
            if (array_diff(array_keys($refund->getDirty()), $allowed) !== []) {
                throw new LogicException('Refund financial details cannot be edited.');
            }
        });
        static::deleting(fn () => throw new LogicException('Refund records are retained as audit records.'));
    }

    protected $fillable = [
        'order_id',
        'payment_id',
        'created_by',
        'processed_by',
        'idempotency_key',
        'amount',
        'item_amount',
        'delivery_amount',
        'commission_reversal',
        'seller_reversal',
        'currency',
        'status',
        'payment_method',
        'reference',
        'reason',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'item_amount' => 'decimal:2',
            'delivery_amount' => 'decimal:2',
            'commission_reversal' => 'decimal:2',
            'seller_reversal' => 'decimal:2',
            'processed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
