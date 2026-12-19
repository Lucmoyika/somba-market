<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatalogImport extends Model
{
    public const STATUS_PREVIEWED = 'previewed';

    public const STATUS_IMPORTED = 'imported';

    protected $fillable = [
        'vendor_id',
        'store_id',
        'uploaded_by',
        'format',
        'status',
        'row_count',
        'rows',
        'imported_at',
    ];

    protected function casts(): array
    {
        return [
            'row_count' => 'integer',
            'rows' => 'array',
            'imported_at' => 'datetime',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
