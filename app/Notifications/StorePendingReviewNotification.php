<?php

namespace App\Notifications;

use App\Models\Store;
use Illuminate\Notifications\Notification;

class StorePendingReviewNotification extends Notification
{
    public function __construct(private readonly Store $store) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => 'store_pending_review',
            'store_id' => $this->store->id,
            'store_name' => $this->store->name,
            'url' => route('admin.stores.index', ['status' => Store::STATUS_PENDING], false),
        ];
    }
}
