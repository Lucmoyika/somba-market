<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class StoreService extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    public const MODE_QUOTE = 'quote';

    public const MODE_DIRECT = 'direct';

    public const MODE_BOTH = 'both';

    protected $fillable = [
        'store_id',
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'currency',
        'duration_minutes',
        'booking_mode',
        'pricing_type',
        'is_featured',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'store_id' => 'integer',
            'category_id' => 'integer',
            'price' => 'decimal:2',
            'duration_minutes' => 'integer',
            'is_featured' => 'boolean',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ServiceBooking::class);
    }

    public function favorites(): MorphMany
    {
        return $this->morphMany(Favorite::class, 'favoritable');
    }

    public function scopeAvailableForBooking(Builder $query): Builder
    {
        return $query
            ->where('store_services.status', self::STATUS_ACTIVE)
            ->whereHas('store', fn (Builder $storeQuery) => $storeQuery
                ->where('status', Store::STATUS_ACTIVE)
                ->where('is_demo', false)
                ->whereHas('vendor', fn (Builder $vendorQuery) => $vendorQuery
                    ->where('status', Vendor::STATUS_ACTIVE)
                    ->where('is_demo', false)));
    }
}
