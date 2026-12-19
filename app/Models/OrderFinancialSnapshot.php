<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class OrderFinancialSnapshot extends Model
{
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Order financial snapshots are immutable.'));
        static::deleting(fn () => throw new LogicException('Order financial snapshots are retained as audit records.'));
    }

    protected $fillable = [
        'order_id',
        'version',
        'currency',
        'item_subtotal',
        'commission_rate',
        'commission_amount',
        'seller_net_amount',
        'delivery_fee',
        'customer_total',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'item_subtotal' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'seller_net_amount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'customer_total' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
