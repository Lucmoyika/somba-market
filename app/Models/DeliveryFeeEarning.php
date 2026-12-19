<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class DeliveryFeeEarning extends Model
{
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Validated delivery earnings are immutable.'));
        static::deleting(fn () => throw new LogicException('Validated delivery earnings are retained as audit records.'));
    }

    protected $fillable = [
        'order_id',
        'delivery_user_id',
        'validated_by',
        'amount',
        'currency',
        'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'validated_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function deliveryUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivery_user_id');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
