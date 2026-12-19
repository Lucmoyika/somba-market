<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class VendorSettlement extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_CANCELLED = 'cancelled';

    protected static function booted(): void
    {
        static::updating(function (self $settlement): void {
            $allowed = ['status', 'processed_by', 'processed_at', 'updated_at'];
            if (array_diff(array_keys($settlement->getDirty()), $allowed) !== []) {
                throw new LogicException('Settlement financial details cannot be edited.');
            }
        });
        static::deleting(fn () => throw new LogicException('Settlement records are retained as audit records.'));
    }

    protected $fillable = [
        'vendor_id',
        'created_by',
        'processed_by',
        'amount',
        'currency',
        'payment_method',
        'reference',
        'status',
        'settlement_date',
        'processed_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'settlement_date' => 'date',
            'processed_at' => 'datetime',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
