<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ServiceBooking extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_QUOTED = 'quoted';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'store_service_id',
        'user_id',
        'customer_name',
        'customer_phone',
        'requested_for',
        'service_address',
        'notes',
        'request_mode',
        'unit_price',
        'currency',
        'provider_amount',
        'provider_currency',
        'provider_message',
        'provider_responded_at',
        'quote_valid_until',
        'accepted_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'store_service_id' => 'integer',
            'user_id' => 'integer',
            'requested_for' => 'datetime',
            'unit_price' => 'decimal:2',
            'provider_amount' => 'decimal:2',
            'provider_responded_at' => 'datetime',
            'quote_valid_until' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(StoreService::class, 'store_service_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(MarketplaceMessage::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(MarketplaceMessage::class)->latestOfMany('created_at');
    }
}
