<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#f97316">
        @include('components.pwa-head')
        <title>{{ __('Local services') }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="public-market min-h-screen bg-slate-50 text-slate-900 antialiased">
        @include('components.public-navigation')
        <main class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <x-public-breadcrumbs :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('Local services')],
            ]" />
            <div class="mt-5">
                <p class="sombra-section-title">{{ __('Discover nearby help') }}</p>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Services from local stores') }}</h1>
                <p class="mt-2 max-w-2xl text-slate-600">{{ __('Send a request to a local provider. The store will contact you to confirm availability, details, and price.') }}</p>
            </div>
            <form method="GET" action="{{ route('services.index') }}" class="mt-7 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-3">
                <label class="text-sm font-semibold text-slate-700">
                    {{ __('Search services') }}
                    <input type="search" name="q" value="{{ $activeSearch }}" maxlength="120" placeholder="{{ __('Trade, service, or provider') }}" class="sombra-input mt-1.5 w-full rounded-xl">
                </label>
                <label class="text-sm font-semibold text-slate-700">
                    {{ __('Service category') }}
                    <select name="category" class="sombra-input mt-1.5 w-full rounded-xl">
                        <option value="">{{ __('All categories') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ __($category->parent->name) }} — {{ __($category->name) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm font-semibold text-slate-700">
                    {{ __('Booking option') }}
                    <select name="mode" class="sombra-input mt-1.5 w-full rounded-xl">
                        <option value="">{{ __('Any option') }}</option>
                        <option value="quote" @selected($activeMode === 'quote')>{{ __('Request a quote') }}</option>
                        <option value="direct" @selected($activeMode === 'direct')>{{ __('Direct booking') }}</option>
                    </select>
                </label>
                <button type="submit" class="sombra-btn-primary justify-center rounded-xl px-5 py-3 sm:col-span-2 lg:col-span-3">{{ __('Apply filters') }}</button>
            </form>

            <div
                class="mt-4 flex flex-wrap items-center gap-3"
                x-data="autoLocation(@js($hasLocation))"
                data-form-error="{{ __('Location detection could not start. Reload the page and retry.') }}"
                data-disabled-message="{{ __('Automatic location detection is paused. Use Retry location detection to resume.') }}"
            >
                <form
                    method="POST"
                    action="{{ route('services.location.store') }}"
                    x-on:submit.prevent="detectLocation($el)"
                    x-ref="locationForm"
                    class="hidden"
                    data-denied-message="{{ __('Location access was denied. Enable it in your browser settings and retry.') }}"
                    data-unavailable-message="{{ __('Your location is unavailable. Check your browser settings and retry.') }}"
                >
                    @csrf
                    <input type="hidden" name="latitude">
                    <input type="hidden" name="longitude">
                    <input type="hidden" name="q" value="{{ $activeSearch }}">
                    <input type="hidden" name="category" value="{{ request('category') }}">
                    <input type="hidden" name="mode" value="{{ $activeMode }}">
                </form>
                <x-drc-location-badge :location="$detectedLocation" :has-coordinates="$hasLocation" />
                <p class="max-w-xl text-sm text-slate-600">{{ __('Your browser location is used to find the nearest supported city in the DRC. Coordinates are kept in your app session and are not sent to a third-party geocoder.') }}</p>
                <p x-cloak x-show="isLocating" role="status" class="basis-full text-sm font-medium text-sky-800">{{ __('Detecting your city...') }}</p>
                <p x-cloak x-show="locationMessage" x-text="locationMessage" role="alert" class="basis-full text-sm text-rose-700"></p>
                <button x-cloak x-show="locationMessage" type="button" x-on:click="retryLocation" class="sombra-btn-secondary rounded-xl px-4 py-2.5">{{ __('Retry location detection') }}</button>
            </div>

            @if ($services->isEmpty())
                <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center">
                    <p class="font-bold text-slate-900">{{ __('No services are available yet.') }}</p>
                    <a href="{{ route('home') }}#boutique" class="sombra-btn-primary mt-4 inline-flex rounded-xl px-5 py-3">{{ __('Browse products') }}</a>
                </div>
            @else
                <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($services as $service)
                        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-orange-200 hover:shadow-xl" data-reveal style="transition-delay: {{ $loop->index * 55 }}ms">
                            <p class="text-xs font-bold uppercase tracking-wider text-orange-700">{{ collect([$service->store->city, $service->store->province])->filter()->join(' · ') }}</p>
                            <h2 class="mt-2 text-xl font-extrabold text-slate-950">{{ $service->name }}</h2>
                            @if ($service->category)
                                <p class="mt-1 text-sm font-medium text-slate-500">{{ __($service->category->name) }}</p>
                            @endif
                            <a href="{{ route('stores.show', $service->store->slug) }}" class="mt-1 inline-block text-sm font-semibold text-slate-600 hover:text-orange-700">{{ $service->store->name }}</a>
                            <p class="mt-3 line-clamp-3 text-sm leading-6 text-slate-600">{{ $service->description }}</p>
                            <p class="mt-4 font-bold text-slate-900">{{ $service->price === null ? __('Price confirmed by the store') : number_format((float) $service->price, 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',').' '.$service->currency }}</p>
                            <p class="mt-1 text-xs font-semibold text-slate-500">{{ $service->booking_mode === 'direct' ? __('Direct booking') : ($service->booking_mode === 'both' ? __('Quote or direct booking') : __('Request a quote')) }}</p>
                            @auth
                                @if (auth()->user()->hasRole('customer'))
                                    @php($isFavorite = in_array($service->id, $favoriteServiceIds, true))
                                    <form method="POST" action="{{ route('customer.favorites.'.($isFavorite ? 'destroy' : 'store'), ['service', $service->slug]) }}" class="mt-4">
                                        @csrf
                                        @if ($isFavorite) @method('DELETE') @endif
                                        <button class="w-full rounded-xl border border-orange-200 px-4 py-2.5 text-sm font-bold text-orange-800 transition hover:bg-orange-50">
                                            {{ $isFavorite ? __('Remove from favorites') : __('Add to favorites') }}
                                        </button>
                                    </form>
                                @endif
                            @endauth
                            <a href="{{ route('services.show', $service) }}" class="sombra-btn-primary mt-4 inline-flex w-full justify-center rounded-xl px-4 py-3">{{ __('View service') }}</a>
                        </article>
                    @endforeach
                </div>
                <div class="mt-8"><x-pagination :paginator="$services" /></div>
            @endif
        </main>
    </body>
</html>
