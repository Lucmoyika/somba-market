<?php

namespace App\Services;

use App\Models\Store;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplicationAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class VendorApplicationAttachmentService
{
    public function store(
        Vendor $vendor,
        ?Store $store,
        User $uploader,
        string $type,
        string $visibility,
        UploadedFile $file,
    ): VendorApplicationAttachment {
        if (! in_array($type, [
            VendorApplicationAttachment::TYPE_STORE_LOGO,
            VendorApplicationAttachment::TYPE_STOREFRONT_PHOTO,
            VendorApplicationAttachment::TYPE_IDENTITY_DOCUMENT,
            VendorApplicationAttachment::TYPE_BUSINESS_DOCUMENT,
        ], true)) {
            throw new RuntimeException('Unsupported vendor application attachment type.');
        }

        if (! in_array($visibility, [
            VendorApplicationAttachment::VISIBILITY_PUBLIC,
            VendorApplicationAttachment::VISIBILITY_PRIVATE,
        ], true)) {
            throw new RuntimeException('Unsupported vendor application attachment visibility.');
        }

        $disk = $visibility === VendorApplicationAttachment::VISIBILITY_PUBLIC
            ? 'vendor_public'
            : 'vendor_private';
        $directory = $vendor->id.($store ? '/'.$store->id : '');
        $path = $file->store($directory, $disk);
        $mimeType = $file->getMimeType();
        $fileSize = $file->getSize();

        if (! is_string($path) || $path === '' || ! is_string($mimeType) || ! is_int($fileSize)) {
            throw new RuntimeException('The vendor application file could not be stored safely.');
        }

        return DB::transaction(function () use ($vendor, $store, $uploader, $type, $visibility, $disk, $path, $mimeType, $fileSize): VendorApplicationAttachment {
            $previousQuery = VendorApplicationAttachment::query()
                ->where('vendor_id', $vendor->id)
                ->where('type', $type)
                ->where('visibility', $visibility)
                ->whereNull('replaced_by');

            if ($store === null) {
                $previousQuery->whereNull('store_id');
            } else {
                $previousQuery->where('store_id', $store->id);
            }

            $previous = $previousQuery->lockForUpdate()->latest('id')->first();
            $attachment = VendorApplicationAttachment::query()->create([
                'vendor_id' => $vendor->id,
                'store_id' => $store?->id,
                'uploaded_by' => $uploader->id,
                'type' => $type,
                'visibility' => $visibility,
                'disk' => $disk,
                'path' => $path,
                'mime_type' => $mimeType,
                'file_size' => $fileSize,
            ]);

            $previous?->update(['replaced_by' => $attachment->id]);

            return $attachment;
        });
    }

    public function publicUrl(VendorApplicationAttachment $attachment): string
    {
        if ($attachment->visibility !== VendorApplicationAttachment::VISIBILITY_PUBLIC
            || $attachment->disk !== 'vendor_public') {
            throw new RuntimeException('Private vendor documents cannot be exposed as public URLs.');
        }

        return Storage::disk('vendor_public')->url($attachment->path);
    }
}
