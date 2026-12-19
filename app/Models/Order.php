<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_PREPARING = 'preparing';

    public const STATUS_READY_FOR_PICKUP = 'ready_for_pickup';

    public const STATUS_OUT_FOR_DELIVERY = 'out_for_delivery';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'order_number',
        'user_id',
        'store_id',
        'assigned_delivery_user_id',
        'store_name',
        'customer_name',
        'customer_phone',
        'delivery_address',
        'delivery_method',
        'payment_method',
        'delivery_fee',
        'status',
        'currency',
        'subtotal',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'store_id' => 'integer',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function assignedDeliveryUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_delivery_user_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(OrderRefund::class);
    }

    public function financialSnapshots(): HasMany
    {
        return $this->hasMany(OrderFinancialSnapshot::class);
    }

    public function latestFinancialSnapshot(): HasOne
    {
        return $this->hasOne(OrderFinancialSnapshot::class)->latestOfMany('version');
    }

    public function deliveryFeeEarning(): HasOne
    {
        return $this->hasOne(DeliveryFeeEarning::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany('created_at');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(MarketplaceMessage::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(MarketplaceMessage::class)->latestOfMany('created_at');
    }

    public function canBeCancelledByCustomer(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function canBeConfirmedByCustomer(): bool
    {
        return $this->delivery_method === 'pickup'
            ? $this->status === self::STATUS_READY_FOR_PICKUP
            : $this->status === self::STATUS_DELIVERED;
    }
}
