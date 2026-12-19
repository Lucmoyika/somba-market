<?php

namespace App\Http\Controllers;

use App\Events\MarketplaceMessageSent;
use App\Models\MarketplaceMessage;
use App\Models\Order;
use App\Models\ServiceBooking;
use App\Models\User;
use App\Notifications\MarketplaceMessageNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarketplaceConversationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isVendor = $user->hasRole('vendor');
        abort_unless($isVendor || $user->hasRole('customer'), 403);

        $orders = Order::query()
            ->whereHas('messages')
            ->with('latestMessage.sender')
            ->withCount([
                'messages as unread_messages_count' => fn ($query) => $query
                    ->where('sender_id', '!=', $user->id)
                    ->whereNull('read_at'),
            ])
            ->withMax('messages', 'created_at');

        if ($isVendor) {
            $orders->whereHas('store.vendor', fn ($query) => $query->where('user_id', $user->id));
        } else {
            $orders->where('user_id', $user->id);
        }

        $orders = $orders
            ->orderByDesc('messages_max_created_at')
            ->paginate(10, ['*'], 'orders_page')
            ->withQueryString();

        $serviceBookings = ServiceBooking::query()
            ->whereHas('messages')
            ->with(['latestMessage.sender', 'service.store'])
            ->withCount([
                'messages as unread_messages_count' => fn ($query) => $query
                    ->where('sender_id', '!=', $user->id)
                    ->whereNull('read_at'),
            ])
            ->withMax('messages', 'created_at');

        if ($isVendor) {
            $serviceBookings->whereHas(
                'service.store.vendor',
                fn ($query) => $query->where('user_id', $user->id),
            );
        } else {
            $serviceBookings->where('user_id', $user->id);
        }

        $serviceBookings = $serviceBookings
            ->orderByDesc('messages_max_created_at')
            ->paginate(10, ['*'], 'services_page')
            ->withQueryString();

        return view('messages.index', compact('orders', 'serviceBookings', 'isVendor'));
    }

    public function order(Request $request, Order $order): View
    {
        $order = $this->authorizedOrder($request, $order);
        $threadKey = 'order:'.$order->id;

        return $this->renderThread(
            $request,
            $threadKey,
            'order_id',
            $order->id,
            __('Order conversation :number', ['number' => $order->order_number]),
            $request->user()->hasRole('customer') ? $order->store_name : $order->customer_name,
            route($request->user()->hasRole('vendor') ? 'vendor.messages.order' : 'customer.messages.order', $order),
            $request->user()->hasRole('customer')
                ? route('customer.orders.show', $order)
                : route('vendor.dashboard'),
        );
    }

    public function sendOrder(Request $request, Order $order): RedirectResponse
    {
        $order = $this->authorizedOrder($request, $order);
        $recipient = $request->user()->hasRole('customer')
            ? $order->store?->vendor?->user
            : $order->customer;

        abort_if($recipient === null, 404);

        return $this->send(
            $request,
            $recipient,
            ['order_id' => $order->id, 'service_booking_id' => null],
            'order',
            $order->id,
        );
    }

    public function serviceBooking(Request $request, ServiceBooking $booking): View
    {
        $booking = $this->authorizedServiceBooking($request, $booking);
        $threadKey = 'service:'.$booking->id;

        return $this->renderThread(
            $request,
            $threadKey,
            'service_booking_id',
            $booking->id,
            __('Service conversation :service', ['service' => $booking->service->name]),
            $request->user()->hasRole('customer') ? $booking->service->store->name : $booking->customer_name,
            route($request->user()->hasRole('vendor') ? 'vendor.messages.service' : 'customer.messages.service', $booking),
            route($request->user()->hasRole('customer') ? 'customer.service-bookings.index' : 'vendor.service-bookings.index'),
        );
    }

    public function sendServiceBooking(Request $request, ServiceBooking $booking): RedirectResponse
    {
        $booking = $this->authorizedServiceBooking($request, $booking);
        $recipient = $request->user()->hasRole('customer')
            ? $booking->service->store->vendor->user
            : $booking->customer;

        return $this->send(
            $request,
            $recipient,
            ['order_id' => null, 'service_booking_id' => $booking->id],
            'service',
            $booking->id,
        );
    }

    private function renderThread(
        Request $request,
        string $threadKey,
        string $foreignKey,
        int $threadId,
        string $title,
        string $otherParty,
        string $postRoute,
        string $backRoute,
    ): View {
        $query = MarketplaceMessage::query()
            ->where($foreignKey, $threadId)
            ->with('sender:id,name')
            ->latest();

        MarketplaceMessage::query()
            ->where($foreignKey, $threadId)
            ->where('sender_id', '!=', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $request->user()->unreadNotifications()
            ->whereJsonContains('data->thread_key', $threadKey)
            ->update(['read_at' => now()]);

        $messages = $query->paginate(50)->withQueryString();
        $messages->setCollection($messages->getCollection()->reverse()->values());

        return view('messages.thread', [
            'messages' => $messages,
            'threadId' => $threadId,
            'threadType' => str_starts_with($threadKey, 'order:') ? 'order' : 'service',
            'title' => $title,
            'otherParty' => $otherParty,
            'postRoute' => $postRoute,
            'backRoute' => $backRoute,
        ]);
    }

    private function send(
        Request $request,
        User $recipient,
        array $thread,
        string $threadType,
        int $threadId,
    ): RedirectResponse {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);
        $threadKey = ($threadType === 'order' ? 'order:' : 'service:').$threadId;

        $message = DB::transaction(function () use ($request, $thread, $validated): MarketplaceMessage {
            return MarketplaceMessage::query()->create([
                'sender_id' => $request->user()->id,
                ...$thread,
                'body' => trim($validated['body']),
            ]);
        });
        $message->loadMissing('sender');
        $recipient->notify(new MarketplaceMessageNotification($message, $threadKey, $threadType, $threadId));
        MarketplaceMessageSent::dispatch($message);

        return back()->with('success', __('Your message has been sent.'));
    }

    private function authorizedOrder(Request $request, Order $order): Order
    {
        if ($request->user()->hasRole('customer')) {
            return $request->user()->orders()
                ->with(['store.vendor.user', 'customer'])
                ->whereKey($order->id)
                ->firstOrFail();
        }

        return Order::query()
            ->with(['store.vendor.user', 'customer'])
            ->whereKey($order->id)
            ->whereHas('store.vendor', fn ($query) => $query->where('user_id', $request->user()->id))
            ->firstOrFail();
    }

    private function authorizedServiceBooking(Request $request, ServiceBooking $booking): ServiceBooking
    {
        if ($request->user()->hasRole('customer')) {
            return $request->user()->serviceBookings()
                ->with(['service.store.vendor.user', 'customer'])
                ->whereKey($booking->id)
                ->firstOrFail();
        }

        return ServiceBooking::query()
            ->with(['service.store.vendor.user', 'customer'])
            ->whereKey($booking->id)
            ->whereHas('service.store.vendor', fn ($query) => $query->where('user_id', $request->user()->id))
            ->firstOrFail();
    }
}
