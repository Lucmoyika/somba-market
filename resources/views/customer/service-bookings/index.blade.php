<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f97316">
        @include('components.pwa-head')
        <title>{{ __('My service requests') }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="public-market min-h-screen bg-slate-50 text-slate-900 antialiased">
        @include('components.public-navigation')
        <main class="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <x-public-breadcrumbs :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('My account'), 'url' => route('customer.dashboard')],
                ['label' => __('My service requests')],
            ]" />
            <div class="mt-5 flex flex-wrap items-end justify-between gap-4">
                <div><h1 class="text-3xl font-extrabold text-slate-950">{{ __('My service requests') }}</h1><p class="mt-2 text-slate-600">{{ __('Track quote requests and booking confirmations from local providers.') }}</p></div>
                <a href="{{ route('services.index') }}" class="sombra-btn-primary rounded-xl px-4 py-3">{{ __('Browse services') }}</a>
            </div>
            @if (session('success'))<p role="status" class="mt-5 rounded-xl bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{{ session('success') }}</p>@endif
            @if ($bookings->isEmpty())
                <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center"><p class="font-bold">{{ __('You have no service requests yet.') }}</p></div>
            @else
                <div class="mt-6 space-y-4">
                    @foreach ($bookings as $booking)
                        <article class="flex flex-wrap items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div>
                                <h2 class="font-extrabold text-slate-950">{{ $booking->service->name }}</h2>
                                <p class="mt-1 text-sm text-slate-600">{{ $booking->service->store->name }}{{ $booking->service->store->province ? ' · '.$booking->service->store->province : '' }} · {{ $booking->created_at->format('Y-m-d H:i') }}</p>
                                <p class="mt-1 text-sm font-semibold text-slate-600">{{ $booking->request_mode === 'direct' ? __('Direct booking') : __('Request a quote') }}</p>
                                <p class="mt-2 text-sm font-semibold text-amber-800">{{ __(Illuminate\Support\Str::headline($booking->status)) }} · {{ $booking->requested_for?->format('Y-m-d') ?? __('Date to be agreed') }}</p>
                                @if ($booking->unit_price !== null)
                                    <p class="mt-2 font-bold text-slate-900">{{ __('Price at request time') }}: {{ number_format((float) $booking->unit_price, 2, ',', ' ') }} {{ $booking->currency }}</p>
                                @endif
                                <a href="{{ route('customer.messages.service', $booking) }}" class="mt-3 inline-flex text-sm font-bold text-orange-700 hover:text-orange-900">{{ __('Message the provider') }} →</a>
                                @if ($booking->provider_amount !== null)
                                    <div class="mt-3 rounded-xl bg-emerald-50 p-4">
                                        <p class="font-bold text-emerald-900">{{ __('Provider quote') }}: {{ number_format((float) $booking->provider_amount, 2, ',', ' ') }} {{ $booking->provider_currency }}</p>
                                        @if ($booking->provider_message)<p class="mt-1 text-sm text-emerald-800">{{ $booking->provider_message }}</p>@endif
                                        @if ($booking->quote_valid_until)<p class="mt-1 text-xs text-emerald-800">{{ __('Quote expires on') }} {{ $booking->quote_valid_until->format('Y-m-d') }}</p>@endif
                                    </div>
                                @elseif ($booking->provider_message)
                                    <p class="mt-3 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">{{ $booking->provider_message }}</p>
                                @endif
                            </div>
                            @if ($booking->status === \App\Models\ServiceBooking::STATUS_QUOTED && $booking->quote_valid_until?->isFuture())
                                <form method="POST" action="{{ route('customer.service-bookings.accept-quote', $booking) }}" data-confirmation data-confirm-title="{{ __('Accept quote') }}" data-confirm-message="{{ __('Accepting the quote confirms the listed price and service request.') }}" data-confirm-item="{{ $booking->service->name }} · {{ $booking->provider_amount }} {{ $booking->provider_currency }}" data-confirm-label="{{ __('Accept quote') }}" data-confirm-variant="neutral">@csrf<button class="sombra-btn-primary rounded-lg px-3 py-2 text-sm">{{ __('Accept quote') }}</button></form>
                            @endif
                            @if ($booking->status === \App\Models\ServiceBooking::STATUS_PENDING)
                                <form method="POST" action="{{ route('customer.service-bookings.cancel', $booking) }}" data-confirmation data-confirm-title="{{ __('Cancel request') }}" data-confirm-message="{{ __('Cancel this service request?') }}" data-confirm-item="{{ $booking->service->name }}" data-confirm-label="{{ __('Cancel request') }}">@csrf<button class="rounded-lg border border-rose-200 px-3 py-2 text-sm font-bold text-rose-700 hover:bg-rose-50">{{ __('Cancel request') }}</button></form>
                            @endif
                            @if ($booking->status === \App\Models\ServiceBooking::STATUS_QUOTED)
                                <form method="POST" action="{{ route('customer.service-bookings.cancel', $booking) }}" data-confirmation data-confirm-title="{{ __('Decline quote') }}" data-confirm-message="{{ __('Declining this quote closes the service request.') }}" data-confirm-item="{{ $booking->service->name }}" data-confirm-label="{{ __('Decline quote') }}">@csrf<button class="rounded-lg border border-rose-200 px-3 py-2 text-sm font-bold text-rose-700 hover:bg-rose-50">{{ __('Decline quote') }}</button></form>
                            @endif
                        </article>
                    @endforeach
                </div>
                <div class="mt-6"><x-pagination :paginator="$bookings" /></div>
            @endif
        </main>
    </body>
</html>
