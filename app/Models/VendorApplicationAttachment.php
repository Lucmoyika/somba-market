<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorApplicationAttachment extends Model
{
    public const TYPE_STORE_LOGO = 'store_logo';

    public const TYPE_STOREFRONT_PHOTO = 'storefront_photo';

    public const TYPE_IDENTITY_DOCUMENT = 'identity_document';

    public const TYPE_BUSINESS_DOCUMENT = 'business_document';

    public const VISIBILITY_PUBLIC = 'public';

    public const VISIBILITY_PRIVATE = 'private';

    protected $fillable = [
        'vendor_id',
        'store_id',
        'uploaded_by',
        'type',
        'visibility',
        'disk',
        'path',
        'mime_type',
        'file_size',
        'replaced_by',
    ];

    protected function casts(): array
    {
        return [
            'vendor_id' => 'integer',
            'store_id' => 'integer',
            'uploaded_by' => 'integer',
            'file_size' => 'integer',
            'replaced_by' => 'integer',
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

    public function replacement(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_by');
    }
}
