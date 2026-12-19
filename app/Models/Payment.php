<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const STATUS_INITIALIZING = 'initializing';

    public const STATUS_PENDING = 'pending';

    public const STATUS_SUCCEEDED = 'succeeded';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'order_id',
        'user_id',
        'provider',
        'payment_method',
        'merchant_transaction_id',
        'provider_transaction_id',
        'idempotency_key',
        'amount',
        'currency',
        'status',
        'payment_url',
        'notify_token',
        'verified_at',
    ];

    protected $hidden = [
        'notify_token',
        'payment_url',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'notify_token' => 'encrypted',
            'verified_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
