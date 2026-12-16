<?php

namespace App\Notifications;

use App\Models\MarketplaceMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MarketplaceMessageNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly MarketplaceMessage $message,
        private readonly string $threadKey,
        private readonly string $threadType,
        private readonly int $threadId,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $routeName = $notifiable->hasRole('vendor')
            ? 'vendor.messages.'.$this->threadType
            : 'customer.messages.'.$this->threadType;

        return [
            'thread_key' => $this->threadKey,
            'sender_name' => $this->message->sender->name,
            'url' => route($routeName, $this->threadId, false),
        ];
    }
}
