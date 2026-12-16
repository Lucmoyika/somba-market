<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#f97316">
        @include('components.pwa-head')
        <title>{{ $service->name }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="public-market min-h-screen bg-slate-50 text-slate-900 antialiased">
        @include('components.public-navigation')
        <main class="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <x-public-breadcrumbs :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('Local services'), 'url' => route('services.index')],
                ['label' => $service->name],
            ]" />
            <div class="mt-6 grid gap-8 lg:grid-cols-[1fr_0.85fr]">
                <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                    <p class="text-sm font-bold uppercase tracking-wider text-orange-700">{{ collect([$service->store->city, $service->store->province])->filter()->join(' · ') }}</p>
                    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ $service->name }}</h1>
                    @if ($service->category)
                        <p class="mt-2 text-sm font-semibold text-slate-500">{{ __($service->category->name) }}</p>
                    @endif
                    <p class="mt-4 whitespace-pre-line leading-7 text-slate-600">{{ $service->description }}</p>
                    <p class="mt-5 text-lg font-extrabold text-slate-950">
                        @if ($service->booking_mode === 'quote' || $service->pricing_type === 'quote')
                            {{ __('Price confirmed by the store') }}
                        @else
                            {{ __(':pricing_type: :price :currency', [
                                'pricing_type' => __([
                                    'fixed' => 'Fixed price',
                                    'starting_from' => 'Starting from',
                                    'hourly' => 'Hourly rate',
                                    'daily' => 'Daily rate',
                                ][$service->pricing_type] ?? 'Fixed price'),
                                'price' => number_format((float) $service->price, 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ','),
                                'currency' => $service->currency,
                            ]) }}
                        @endif
                    </p>
                    @if ($service->duration_minutes)
                        <p class="mt-2 text-sm text-slate-600">{{ __('Approximate duration') }}: {{ $service->duration_minutes }} {{ __('minutes') }}</p>
                    @endif
                    <div class="mt-6 rounded-2xl bg-slate-50 p-4">
                        <h2 class="font-bold text-slate-900">{{ $service->store->name }}</h2>
                        <p class="mt-1 text-sm text-slate-600">{{ $service->store->address }}{{ $service->store->city ? ' · '.$service->store->city : '' }}</p>
                        @if ($service->store->phone)<p class="mt-1 text-sm text-slate-600">{{ $service->store->phone }}</p>@endif
                    </div>
                    @auth
                        @if (auth()->user()->hasRole('customer'))
                            <form method="POST" action="{{ route('customer.favorites.'.($isFavorite ? 'destroy' : 'store'), ['service', $service->slug]) }}" class="mt-4">
                                @csrf
                                @if ($isFavorite) @method('DELETE') @endif
                                <button class="rounded-xl border border-orange-200 px-4 py-2.5 text-sm font-bold text-orange-800 transition hover:bg-orange-50">
                                    {{ $isFavorite ? __('Remove from favorites') : __('Add to favorites') }}
                                </button>
                            </form>
                        @endif
                    @endauth
                </section>
                <section class="h-fit rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                    <h2 class="text-xl font-extrabold text-slate-950">{{ $service->booking_mode === 'direct' ? __('Request a booking') : __('Request a quote') }}</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-600">{{ __('Your request is pending until the provider responds. Direct booking prices are saved with your request.') }}</p>
                    @auth
                        @if (auth()->user()->hasRole('customer'))
                            <form method="POST" action="{{ route('customer.services.bookings.store', $service) }}" class="mt-5 space-y-4" x-data="serviceRequestMode(@js($service->booking_mode === 'direct' ? 'direct' : 'quote'))">
                                @csrf
                                @if ($service->booking_mode === 'both')
                                    <label class="block text-sm font-semibold text-slate-700">{{ __('How would you like to proceed?') }}
                                        <select name="request_mode" x-model="mode" class="sombra-input mt-1.5 w-full rounded-xl">
                                            <option value="quote">{{ __('Request a quote') }}</option>
                                            <option value="direct">{{ __('Direct booking') }}</option>
                                        </select>
                                    </label>
                                @else
                                    <input type="hidden" name="request_mode" value="{{ $service->booking_mode }}">
                                @endif
                                <label class="block text-sm font-semibold text-slate-700">{{ __('Your name') }}<input name="customer_name" required maxlength="255" value="{{ old('customer_name', auth()->user()->name) }}" class="sombra-input mt-1.5 w-full rounded-xl"></label>
                                <label class="block text-sm font-semibold text-slate-700">{{ __('Phone number') }}<input name="customer_phone" type="tel" required maxlength="40" value="{{ old('customer_phone') }}" class="sombra-input mt-1.5 w-full rounded-xl"></label>
                                <label class="block text-sm font-semibold text-slate-700">{{ __('Preferred date') }}<input name="requested_for" type="date" min="{{ now()->toDateString() }}" value="{{ old('requested_for') }}" x-bind:required="mode === 'direct'" class="sombra-input mt-1.5 w-full rounded-xl"></label>
                                <label class="block text-sm font-semibold text-slate-700">{{ __('Service address, if needed') }}<textarea name="service_address" rows="2" maxlength="2000" class="sombra-input mt-1.5 w-full rounded-xl">{{ old('service_address') }}</textarea></label>
                                <label class="block text-sm font-semibold text-slate-700">{{ __('Additional details') }}<textarea name="notes" rows="3" maxlength="2000" x-bind:required="mode === 'quote'" class="sombra-input mt-1.5 w-full rounded-xl">{{ old('notes') }}</textarea></label>
                                <button type="submit" class="sombra-btn-primary w-full justify-center rounded-xl px-5 py-3" x-text="mode === 'direct' ? @js(__('Send booking request')) : @js(__('Send quote request'))"></button>
                            </form>
                        @else
                            <p class="mt-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-900">{{ __('Sign in with a customer account to request this service.') }}</p>
                        @endif
                    @else
                        <a href="{{ route('home', ['auth' => 'login']) }}" class="sombra-btn-primary mt-5 flex justify-center rounded-xl px-5 py-3">{{ __('Sign in to request this service') }}</a>
                    @endauth
                </section>
            </div>
        </main>
    </body>
</html>
