<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
        'sku',
        'price',
        'currency',
        'stock',
        'image_url',
        'is_demo',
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

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
