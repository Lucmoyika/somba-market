<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f97316">
        @include('components.pwa-head')
        <title>{{ __('Your conversations') }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="public-market min-h-screen bg-slate-50 text-slate-900 antialiased">
        @include('components.public-navigation')
        <main class="mx-auto max-w-5xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
            <x-public-breadcrumbs :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('My account'), 'url' => $isVendor ? route('vendor.dashboard') : route('customer.dashboard')],
                ['label' => __('Messages')],
            ]" />

            <header class="mt-6">
                <p class="sombra-section-title">{{ __('Private conversations') }}</p>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Your conversations') }}</h1>
                <p class="mt-2 text-slate-600">{{ __('Messages about your orders and service requests appear here.') }}</p>
            </header>

            @if ($orders->isEmpty() && $serviceBookings->isEmpty())
                <p class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600">
                    {{ __('You have no conversations yet. Start one from an order or service request.') }}
                </p>
            @endif

            @if ($orders->isNotEmpty())
                <section class="mt-8" aria-labelledby="order-conversations-heading">
                    <h2 id="order-conversations-heading" class="text-xl font-extrabold text-slate-900">{{ __('Order conversations') }}</h2>
                    <ul class="mt-4 divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        @foreach ($orders as $order)
                            @php($threadRoute = $isVendor ? 'vendor.messages.order' : 'customer.messages.order')
                            <li>
                                <a href="{{ route($threadRoute, $order) }}" class="flex flex-wrap items-center gap-4 p-4 transition hover:bg-orange-50/60 sm:p-5">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-orange-100 text-orange-700" aria-hidden="true">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h6m-8 8 3.2-3H18a3 3 0 003-3V6a3 3 0 00-3-3H6a3 3 0 00-3 3v11a3 3 0 003 3Z"/></svg>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex flex-wrap items-center gap-2 font-bold text-slate-900">{{ __('Order conversation :number', ['number' => $order->order_number]) }}
                                            @if ($order->unread_messages_count > 0)
                                                <span aria-label="{{ __('Unread messages') }}" title="{{ __('Unread messages') }}" class="rounded-full bg-orange-600 px-2 py-0.5 text-xs font-bold text-white">{{ $order->unread_messages_count }}</span>
                                            @endif
                                        </span>
                                        <span class="mt-1 block text-sm text-slate-600">{{ $isVendor ? $order->customer_name : $order->store_name }}</span>
                                        <span class="mt-1 block truncate text-sm text-slate-500">{{ $order->latestMessage->sender->name }}: {{ $order->latestMessage->body }}</span>
                                    </span>
                                    <time datetime="{{ $order->latestMessage->created_at->toAtomString() }}" class="text-xs text-slate-500">{{ $order->latestMessage->created_at->format('Y-m-d H:i') }}</time>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    @if ($orders->hasPages())
                        <div class="mt-4">{{ $orders->links() }}</div>
                    @endif
                </section>
            @endif

            @if ($serviceBookings->isNotEmpty())
                <section class="mt-8" aria-labelledby="service-conversations-heading">
                    <h2 id="service-conversations-heading" class="text-xl font-extrabold text-slate-900">{{ __('Service conversations') }}</h2>
                    <ul class="mt-4 divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        @foreach ($serviceBookings as $booking)
                            @php($threadRoute = $isVendor ? 'vendor.messages.service' : 'customer.messages.service')
                            <li>
                                <a href="{{ route($threadRoute, $booking) }}" class="flex flex-wrap items-center gap-4 p-4 transition hover:bg-orange-50/60 sm:p-5">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700" aria-hidden="true">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h6m-8 8 3.2-3H18a3 3 0 003-3V6a3 3 0 00-3-3H6a3 3 0 00-3 3v11a3 3 0 003 3Z"/></svg>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex flex-wrap items-center gap-2 font-bold text-slate-900">{{ __('Service conversation :service', ['service' => $booking->service->name]) }}
                                            @if ($booking->unread_messages_count > 0)
                                                <span aria-label="{{ __('Unread messages') }}" title="{{ __('Unread messages') }}" class="rounded-full bg-orange-600 px-2 py-0.5 text-xs font-bold text-white">{{ $booking->unread_messages_count }}</span>
                                            @endif
                                        </span>
                                        <span class="mt-1 block text-sm text-slate-600">{{ $isVendor ? $booking->customer_name : $booking->service->store->name }}</span>
                                        <span class="mt-1 block truncate text-sm text-slate-500">{{ $booking->latestMessage->sender->name }}: {{ $booking->latestMessage->body }}</span>
                                    </span>
                                    <time datetime="{{ $booking->latestMessage->created_at->toAtomString() }}" class="text-xs text-slate-500">{{ $booking->latestMessage->created_at->format('Y-m-d H:i') }}</time>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    @if ($serviceBookings->hasPages())
                        <div class="mt-4">{{ $serviceBookings->links() }}</div>
                    @endif
                </section>
            @endif
        </main>
    </body>
</html>
