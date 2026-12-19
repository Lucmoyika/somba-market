<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VendorApplicationAttachment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VendorApplicationAttachmentController extends Controller
{
    public function download(VendorApplicationAttachment $attachment): StreamedResponse
    {
        abort_unless(
            $attachment->visibility === VendorApplicationAttachment::VISIBILITY_PRIVATE
                && $attachment->disk === 'vendor_private',
            404,
        );

        return Storage::disk('vendor_private')->download($attachment->path);
    }
}
