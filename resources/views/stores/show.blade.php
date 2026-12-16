<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#f97316">
        @include('components.pwa-head')
        <title>{{ $store->name }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="public-market min-h-screen bg-slate-50 text-slate-900 antialiased">
        @include('components.public-navigation')

        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
            <x-public-breadcrumbs :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('Local stores'), 'url' => route('home').'#boutiques'],
                ['label' => $store->name],
            ]" />

            <section class="mt-6 overflow-hidden rounded-3xl bg-slate-950 text-white shadow-xl">
                <div class="grid lg:grid-cols-[1fr_0.8fr]">
                    <div class="p-6 sm:p-9 lg:p-12">
                        <p class="text-sm font-bold uppercase tracking-[0.18em] text-orange-300">{{ __('Local store') }}</p>
                        <h1 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">{{ $store->name }}</h1>
                        <p class="mt-4 max-w-2xl leading-7 text-slate-300">{{ $store->description ?: __('Discover products from this local store.') }}</p>
                        <div class="mt-6 flex flex-wrap gap-3">
                            @if ($store->city || $store->province || $store->address)
                                <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-3 text-sm font-semibold">
                                    <svg class="h-4 w-4 text-orange-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1116 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                                    {{ collect([$store->address, $store->city, $store->province])->filter()->join(', ') }}
                                </span>
                            @endif
                            @if ($store->phone)
                                <a href="tel:{{ $store->phone }}" class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-3 text-sm font-semibold transition hover:bg-white/20">
                                    <svg class="h-4 w-4 text-orange-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 4h4l2 5-3 2a15 15 0 006 6l2-3 5 2v4a2 2 0 01-2 2A17 17 0 013 6a2 2 0 012-2Z"/></svg>
                                    {{ __('Call store') }}
                                </a>
                            @endif
                            @if ($store->latitude !== null && $store->longitude !== null)
                                <a href="https://www.google.com/maps/dir/?api=1&amp;destination={{ $store->latitude }},{{ $store->longitude }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-xl bg-orange-500 px-4 py-3 text-sm font-bold transition hover:bg-orange-400">
                                    {{ __('Get directions') }}
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                                </a>
                            @endif
                            @auth
                                @if (auth()->user()->hasRole('customer'))
                                    <form method="POST" action="{{ route('customer.favorites.'.($isStoreFavorite ? 'destroy' : 'store'), ['store', $store->slug]) }}">
                                        @csrf
                                        @if ($isStoreFavorite) @method('DELETE') @endif
                                        <button class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-3 text-sm font-bold text-white transition hover:bg-white/20">
                                            {{ $isStoreFavorite ? __('Remove from favorites') : __('Add to favorites') }}
                                        </button>
                                    </form>
                                @endif
                            @endauth
                        </div>
                    </div>
                    <div class="relative min-h-56 bg-slate-800 lg:min-h-full">
                        @if ($storeImage)
                            <img src="{{ $storeImage }}" alt="{{ $store->name }}" class="absolute inset-0 h-full w-full object-cover opacity-80">
                        @else
                            <div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-orange-600 to-slate-900">
                                <span class="text-7xl font-black text-white/90">{{ mb_substr($store->name, 0, 1) }}</span>
                            </div>
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/60 to-transparent"></div>
                        <p class="absolute bottom-5 left-5 rounded-full bg-white/15 px-4 py-2 text-sm font-bold text-white backdrop-blur">{{ trans_choice(':count product|:count products', count($products), ['count' => count($products)]) }}</p>
                    </div>
                </div>
            </section>

            <section class="mt-10" x-data="publicCatalog(@js($products), @js(__('All')), @js(__('All')), {}, '', @js($favoriteSlugs), @js(auth()->user()?->hasRole('customer') ?? false), @js(route('customer.favorites.store', ['type' => 'product', 'slug' => '__slug__'])), @js(route('customer.favorites.destroy', ['type' => 'product', 'slug' => '__slug__'])), @js(__('Unable to sync favorites. Try again.')))">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="sombra-section-title">{{ __('Shop this store') }}</p>
                        <h2 class="mt-2 text-2xl font-extrabold text-slate-950">{{ __('Available products') }}</h2>
                    </div>
                    @if (count($products) > 0)
                        <label class="relative block w-full sm:max-w-sm">
                            <span class="sr-only">{{ __('Search products or stores') }}</span>
                            <input type="search" x-model.debounce.150ms="query" placeholder="{{ __('Product, category, store...') }}" class="sombra-input rounded-xl bg-white py-3 pl-4 pr-4">
                        </label>
                    @endif
                </div>

                @if (count($products) > 0)
                    <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($products as $product)
                            <x-public-product-card :product="$product" />
                        @endforeach
                    </div>
                    <div x-cloak x-show="!products.some((product) => matches(product))" class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
                        <p class="font-bold text-slate-900">{{ __('No products found') }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ __('Try another keyword or choose a different category.') }}</p>
                    </div>
                @else
                    <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                        <p class="font-bold text-slate-900">{{ __('This store has no available products right now.') }}</p>
                        <a href="{{ route('home') }}#boutiques" class="sombra-btn-primary mt-5 inline-flex rounded-xl px-5 py-3">{{ __('Browse local stores') }}</a>
                    </div>
                @endif
            </section>
        </main>
    </body>
</html>
