<?php

use App\Models\Order;
use App\Models\ServiceBooking;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('orders.{orderId}', function (User $user, int $orderId): bool {
    $order = Order::query()->with('store.vendor')->find($orderId);

    if ($order === null) {
        return false;
    }

    if ($user->hasAnyRole(['admin', 'super_admin', 'support'])) {
        return true;
    }

    return ($user->hasRole('customer') && $order->user_id === $user->id)
        || ($user->hasRole('vendor') && $order->store?->vendor?->user_id === $user->id)
        || ($user->hasRole('delivery') && $order->assigned_delivery_user_id === $user->id);
});

Broadcast::channel('order-conversations.{orderId}', function (User $user, int $orderId): bool {
    $order = Order::query()->with('store.vendor')->find($orderId);

    return $order !== null
        && ($user->hasAnyRole(['admin', 'super_admin', 'support'])
            || ($user->hasRole('customer') && $order->user_id === $user->id)
            || ($user->hasRole('vendor') && $order->store?->vendor?->user_id === $user->id));
});

Broadcast::channel('service-bookings.{bookingId}', function (User $user, int $bookingId): bool {
    $booking = ServiceBooking::query()->with('service.store.vendor')->find($bookingId);

    if ($booking === null) {
        return false;
    }

    return $user->hasAnyRole(['admin', 'super_admin', 'support'])
        || ($user->hasRole('customer') && $booking->user_id === $user->id)
        || ($user->hasRole('vendor') && $booking->service?->store?->vendor?->user_id === $user->id);
});
