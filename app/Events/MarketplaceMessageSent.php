<?php

namespace App\Events;

use App\Models\MarketplaceMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MarketplaceMessageSent implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(public MarketplaceMessage $message) {}

    public function broadcastOn(): array
    {
        return $this->message->order_id !== null
            ? [new PrivateChannel('order-conversations.'.$this->message->order_id)]
            : [new PrivateChannel('service-bookings.'.$this->message->service_booking_id)];
    }

    public function broadcastAs(): string
    {
        return 'marketplace.message.sent';
    }

    public function broadcastWith(): array
    {
        return [
            'sender_name' => $this->message->sender?->name,
            'body' => $this->message->body,
            'created_at' => $this->message->created_at?->toIso8601String(),
        ];
    }
}
