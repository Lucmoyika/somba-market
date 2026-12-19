<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Product extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'store_id',
        'category_id',
        'name',
        'slug',
        'description',
        'brand',
        'sku',
        'price',
        'currency',
        'stock',
        'image_url',
        'is_demo',
        'is_featured',
        'gallery_images',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'store_id' => 'integer',
            'category_id' => 'integer',
            'price' => 'decimal:2',
            'stock' => 'integer',
            'is_demo' => 'boolean',
            'is_featured' => 'boolean',
            'gallery_images' => 'array',
            'status' => 'string',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function favorites(): MorphMany
    {
        return $this->morphMany(Favorite::class, 'favoritable');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function scopeAvailableForPurchase(Builder $query): Builder
    {
        return $query
            ->where('products.status', self::STATUS_ACTIVE)
            ->where('products.is_demo', false)
            ->where('products.price', '>', 0)
            ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery->where('is_active', true))
            ->whereHas('store', function (Builder $storeQuery) {
                $storeQuery->where('status', Store::STATUS_ACTIVE)
                    ->where('is_demo', false)
                    ->whereHas('vendor', fn (Builder $vendorQuery) => $vendorQuery
                        ->where('status', Vendor::STATUS_ACTIVE)
                        ->where('is_demo', false));
            });
    }
}
