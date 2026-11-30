<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="{{ __('Discover Somba Market, an online marketplace for products and local shops.') }}">
        <meta name="theme-color" content="#f97316">
        <title>{{ config('app.name', 'Somba Market') }} — {{ __('The market close to you.') }}</title>
        <link rel="preconnect" href="https://images.unsplash.com">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="public-market min-h-screen bg-white text-slate-900 antialiased">
        @include('components.public-navigation')

        <main>
            <section id="accueil" class="overflow-hidden bg-orange-50/60">
                <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-[1fr_0.95fr] lg:items-center lg:px-8 lg:py-20">
                    <div class="relative z-10">
                        <p class="inline-flex items-center gap-2 rounded-full border border-orange-100 bg-white px-3.5 py-2 text-xs font-bold uppercase tracking-[0.16em] text-orange-700 shadow-sm">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                            {{ __('Local shopping, made simple') }}
                        </p>
                        <h1 class="mt-6 max-w-2xl text-4xl font-extrabold leading-tight tracking-tight text-slate-950 sm:text-5xl lg:text-6xl">
                            {{ __('Everything you love,') }} <span class="text-orange-600">{{ __('close to home.') }}</span>
                        </h1>
                        <p class="mt-5 max-w-xl text-base leading-7 text-slate-600 sm:text-lg sm:leading-8">
                            {{ __('Discover products from local shops, compare offers, and find your next favorite.') }}
                        </p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            <a href="#boutique" class="sombra-btn-primary gap-2 rounded-xl px-5 py-3">
                                {{ __('Explore the shop') }}
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </a>
                            @guest
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="sombra-btn-secondary rounded-xl px-5 py-3">{{ __('Sell on Somba') }}</a>
                            @endif
                            @endguest
                        </div>
                        <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3 text-sm text-slate-600">
                            <span class="inline-flex items-center gap-2">
                                <svg class="h-5 w-5 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                                {{ __('Local vendors') }}
                            </span>
                            <span class="inline-flex items-center gap-2">
                                <svg class="h-5 w-5 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                                {{ __('Easy shopping') }}
                            </span>
                        </div>
                    </div>

                    <div class="relative mx-auto w-full max-w-xl">
                        <div class="absolute -left-8 top-10 h-40 w-40 rounded-full bg-amber-200/70 blur-3xl"></div>
                        <div class="absolute -bottom-8 -right-6 h-48 w-48 rounded-full bg-orange-300/60 blur-3xl"></div>
                        <div class="relative overflow-hidden rounded-[2rem] bg-slate-200 shadow-2xl shadow-orange-900/10">
                            <img
                                src="https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=1400&q=90"
                                alt="{{ __('A market stall with fresh, colorful produce') }}"
                                fetchpriority="high"
                                class="h-[340px] w-full object-cover sm:h-[440px]"
                            >
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/60 via-transparent to-transparent"></div>
                            <div class="absolute inset-x-0 bottom-0 flex items-end justify-between gap-4 p-5 text-white sm:p-7">
                                <div>
                                    <p class="text-sm font-medium text-white/80">{{ __('Great finds start here') }}</p>
                                    <p class="mt-1 text-xl font-bold sm:text-2xl">{{ __('A selection for you') }}</p>
                                </div>
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-white/20 backdrop-blur-md" aria-hidden="true">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                                </span>
                            </div>
                        </div>
                        <div class="absolute -bottom-5 left-4 rounded-2xl border border-slate-100 bg-white p-3.5 shadow-xl sm:-left-5 sm:p-4">
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700" aria-hidden="true">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 7h13v11H3zM16 11h3l3 3v4h-6z"/><circle cx="7.5" cy="18.5" r="1.5"/><circle cx="18.5" cy="18.5" r="1.5"/></svg>
                                </span>
                                <span>
                                    <span class="block text-sm font-bold text-slate-900">{{ __('At your own pace') }}</span>
                                    <span class="block text-xs text-slate-500">{{ __('Browse, choose, enjoy') }}</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section
                id="categories"
                x-data="{
                    selectedCategory: @js($activeCategory),
                    scrollCategories(direction) {
                        this.$refs.categoryTrack.scrollBy({
                            left: direction * this.$refs.categoryTrack.clientWidth * 0.8,
                            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                        });
                    },
                }"
                class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8"
            >
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="sombra-section-title">{{ __('Discover') }}</p>
                        <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">{{ __('Browse categories') }}</h2>
                    </div>
                    <a href="#boutique" class="inline-flex items-center gap-2 text-sm font-bold text-orange-600 transition hover:text-orange-700">
                        {{ __('View the selection') }}
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </a>
                </div>

                @if (count($categoryCards) > 0)
                    <div class="mt-6 flex items-center justify-end gap-2">
                        <button type="button" x-on:click="scrollCategories(-1)" aria-controls="category-carousel" aria-label="{{ __('Previous categories') }}" class="flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/50">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                        </button>
                        <button type="button" x-on:click="scrollCategories(1)" aria-controls="category-carousel" aria-label="{{ __('Next categories') }}" class="flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/50">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                        </button>
                    </div>
                    <div id="category-carousel" x-ref="categoryTrack" role="region" aria-label="{{ __('Browse categories') }}" class="sombra-category-track mt-3 flex snap-x snap-mandatory gap-4 overflow-x-auto scroll-smooth pb-3">
                        @foreach ($categoryCards as $category)
                        <button
                            type="button"
                            x-on:click="selectedCategory = @js($category['name']); $dispatch('somba-category', @js($category['name'])); document.getElementById('boutique').scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })"
                            x-bind:aria-pressed="selectedCategory === @js($category['name'])"
                            x-bind:class="selectedCategory === @js($category['name']) ? 'border-orange-500 ring-2 ring-orange-500/20' : 'border-slate-200 hover:border-orange-300'"
                            class="group relative w-56 shrink-0 snap-start overflow-hidden rounded-2xl border bg-white text-left shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/50 sm:w-64"
                        >
                            @if ($category['image'])
                                <img src="{{ $category['image'] }}" alt="{{ __('Products in :category', ['category' => $category['name']]) }}" loading="lazy" class="h-36 w-full object-cover transition duration-500 group-hover:scale-105 sm:h-40">
                            @else
                                <div class="flex h-36 items-center justify-center bg-gradient-to-br from-orange-100 to-amber-50 text-orange-700 sm:h-40" aria-hidden="true">
                                    <svg class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M4 5h7v7H4zM13 5h7v7h-7zM4 14h7v7H4zM13 14h7v7h-7z"/></svg>
                                </div>
                            @endif
                            <span class="flex items-center justify-between gap-2 px-4 py-3.5">
                                <span class="truncate font-bold text-slate-800 group-hover:text-orange-700">{{ $category['name'] }}</span>
                                <svg class="h-4 w-4 shrink-0 text-orange-600 transition-transform group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </span>
                        </button>
                        @endforeach
                    </div>
                @else
                    <p class="mt-6 rounded-2xl border border-dashed border-slate-300 px-5 py-8 text-center text-sm text-slate-600">{{ __('Categories will appear here as local stores add products.') }}</p>
                @endif
            </section>

            <section id="boutique" class="bg-slate-50 py-14 sm:py-16">
                <div
                    class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"
                    x-data="publicCatalog(@js($products), @js(__('All')), @js($activeCategory))"
                    x-on:somba-category.window="activeCategory = $event.detail"
                >
                    <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                        <div>
                            <p class="sombra-section-title">{{ __('Today’s picks') }}</p>
                            <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">{{ __('Finds you don’t want to miss') }}</h2>
                            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">{{ __('A preview of products you can discover from local vendors.') }}</p>
                        </div>
                        <label class="relative block w-full md:max-w-sm">
                            <span class="sr-only">{{ __('Search products or stores') }}</span>
                            <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                            <input
                                type="search"
                                x-model.debounce.150ms="query"
                                placeholder="{{ __('Product, category, store...') }}"
                                class="sombra-input rounded-xl bg-white py-3 pl-11 pr-4"
                            >
                        </label>
                    </div>

                    <div class="mt-6 flex gap-2 overflow-x-auto pb-2" aria-label="{{ __('Filter by category') }}">
                        @foreach ($categories as $category)
                            <button
                                type="button"
                                x-on:click="activeCategory = @js($category)"
                                x-bind:class="activeCategory === @js($category) ? 'border-orange-600 bg-orange-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-orange-200 hover:text-orange-700'"
                                class="shrink-0 rounded-full border px-4 py-2 text-sm font-semibold transition"
                                x-bind:aria-pressed="activeCategory === @js($category)"
                            >{{ $category }}</button>
                        @endforeach
                    </div>

                    <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($products as $product)
                            <article
                                x-data="{ quantity: 1 }"
                                x-show="matches(@js($product))"
                                class="group overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:border-orange-200 hover:shadow-xl hover:shadow-slate-900/10"
                            >
                                <div class="relative overflow-hidden bg-slate-100">
                                    <img
                                        src="{{ $product['image'] }}"
                                        alt="{{ $product['alt'] }}"
                                        loading="lazy"
                                        class="h-56 w-full object-cover transition duration-500 group-hover:scale-105"
                                    >
                                    <span class="absolute left-3 top-3 rounded-full bg-white/95 px-3 py-1.5 text-xs font-bold text-slate-900 shadow-sm">{{ $product['is_demo'] ? __('Demo') : ($product['stock'] > 0 ? __('In stock') : __('Out of stock')) }}</span>
                                    <span class="absolute right-3 top-3 rounded-full bg-white/90 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ $product['category'] }}</span>
                                    <div class="catalog-card-actions absolute inset-x-3 top-12 flex justify-end gap-2 opacity-100 transition duration-300 sm:translate-y-2 sm:opacity-0 sm:group-hover:translate-y-0 sm:group-hover:opacity-100 sm:group-focus-within:translate-y-0 sm:group-focus-within:opacity-100">
                                            @if ($product['is_demo'])
                                                <button type="button" disabled aria-label="{{ __('Demo preview only.') }}" title="{{ __('Demo preview only.') }}" class="flex h-10 w-10 cursor-not-allowed items-center justify-center rounded-full bg-white/80 text-slate-400 shadow-lg">
                                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                                                </button>
                                            @else
                                            <a href="{{ route('products.show', $product['slug']) }}" aria-label="{{ __('View product') }}: {{ $product['name'] }}" title="{{ __('View product') }}" class="flex h-10 w-10 items-center justify-center rounded-full bg-white text-slate-900 shadow-lg transition duration-200 hover:scale-110 hover:bg-orange-500 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500">
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                                            </a>
                                            @endif
                                            <button
                                                type="button"
                                                x-on:click.stop="toggleFavorite(@js($product['slug']))"
                                                x-bind:aria-label="isFavorite(@js($product['slug'])) ? @js(__('Remove from favorites')) : @js(__('Add to favorites'))"
                                                x-bind:aria-pressed="isFavorite(@js($product['slug']))"
                                                x-bind:title="isFavorite(@js($product['slug'])) ? @js(__('Remove from favorites')) : @js(__('Add to favorites'))"
                                                x-bind:class="isFavorite(@js($product['slug'])) ? 'bg-orange-500 text-white' : 'bg-white text-slate-900 hover:bg-orange-500 hover:text-white'"
                                                class="flex h-10 w-10 items-center justify-center rounded-full shadow-lg transition duration-200 hover:scale-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500"
                                            >
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.8 8.7c0 5.2-8.8 10.1-8.8 10.1S3.2 13.9 3.2 8.7a4.5 4.5 0 018.8-1.2 4.5 4.5 0 018.8 1.2Z"/></svg>
                                            </button>
                                    </div>
                                </div>
                                <div class="p-4">
                                    <p class="text-xs font-medium text-slate-500">{{ $product['vendor'] }}</p>
                                    <h3 class="mt-1 truncate font-bold text-slate-900">{{ $product['name'] }}</h3>
                                    <div class="mt-4 flex items-center justify-between gap-3">
                                        <p class="font-extrabold text-slate-950">{{ number_format($product['price'], 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} <span class="text-sm font-semibold text-slate-500">{{ $product['currency'] }}</span></p>
                                        @if ($product['is_demo'])
                                            <span class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-500">{{ __('Sample') }}</span>
                                        @endif
                                    </div>
                                        <div class="mt-4 flex items-center justify-between gap-3">
                                            <span class="text-xs font-semibold text-slate-500">{{ __('Selected total') }}</span>
                                            <span x-text="formatTotal(@js($product['price']), quantity, @js($product['currency']))" aria-live="polite" class="text-sm font-extrabold text-slate-950"></span>
                                        </div>
                                        @if ($product['stock'] > 0)
                                            <div class="mt-4 flex items-center justify-between gap-3">
                                                <span class="text-sm font-semibold text-slate-700">{{ __('Quantity') }}</span>
                                                <div role="group" aria-label="{{ __('Quantity') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-slate-50 p-1">
                                                    <button
                                                        type="button"
                                                        x-on:click="quantity = Math.max(1, quantity - 1)"
                                                        x-bind:disabled="quantity <= 1"
                                                        aria-label="{{ __('Decrease quantity') }}"
                                                        class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-700 transition hover:bg-white hover:text-orange-700 disabled:cursor-not-allowed disabled:opacity-40"
                                                    ><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14"/></svg></button>
                                                    <input
                                                        type="number"
                                                        name="quantity"
                                                        @if (! $product['is_demo']) form="quick-buy-{{ $product['id'] }}" @endif
                                                        min="1"
                                                        max="{{ $product['stock'] }}"
                                                        step="1"
                                                        value="1"
                                                        x-model.number="quantity"
                                                        x-on:change="quantity = Math.min({{ (int) $product['stock'] }}, Math.max(1, Math.trunc(Number($event.target.value) || 1)))"
                                                        aria-label="{{ __('Quantity') }}"
                                                        class="w-12 border-0 bg-transparent p-0 text-center text-sm font-bold text-slate-900 focus:ring-0"
                                                    >
                                                    <button
                                                        type="button"
                                                        x-on:click="quantity = Math.min({{ (int) $product['stock'] }}, quantity + 1)"
                                                        x-bind:disabled="quantity >= {{ (int) $product['stock'] }}"
                                                        aria-label="{{ __('Increase quantity') }}"
                                                        class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-700 transition hover:bg-white hover:text-orange-700 disabled:cursor-not-allowed disabled:opacity-40"
                                                    ><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14m-7-7h14"/></svg></button>
                                                </div>
                                            </div>
                                            @if ($product['is_demo'])
                                                <div class="mt-4 grid grid-cols-2 gap-2">
                                                    <button type="button" disabled title="{{ __('Demo products cannot be purchased.') }}" class="inline-flex cursor-not-allowed items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-100 px-2.5 py-2.5 text-xs font-bold text-slate-500">
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.4 12.2a2 2 0 002 1.6h8.8a2 2 0 002-1.6L22 8H6"/><path stroke-linecap="round" d="M12 10v6m-3-3h6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                                                        {{ __('Add to cart') }}
                                                    </button>
                                                    <button type="button" disabled title="{{ __('Demo products cannot be purchased.') }}" class="inline-flex cursor-not-allowed items-center justify-center gap-1.5 rounded-xl bg-slate-300 px-2.5 py-2.5 text-xs font-bold text-slate-600">
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4M12 3l2.4 1.7 2.9-.1.9 2.7 2.3 1.8-1 2.7.6 2.8-2.5 1.5-1.3 2.6-2.9-.5L12 21l-2.4-1.7-2.9.1-.9-2.7-2.3-1.8 1-2.7-.6-2.8 2.5-1.5 1.3-2.6 2.9.5L12 3Z"/></svg>
                                                        {{ __('Buy now') }}
                                                    </button>
                                                </div>
                                                <p class="mt-2 text-center text-xs text-slate-500">{{ __('Demo products cannot be purchased.') }}</p>
                                            @else
                                            <form id="quick-buy-{{ $product['id'] }}" method="POST" action="{{ route('cart.items.store', $product['id']) }}" class="mt-4 grid grid-cols-2 gap-2">
                                                @csrf
                                                <button type="submit" name="buy_now" value="0" class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-orange-200 bg-orange-50 px-2.5 py-2.5 text-xs font-bold text-orange-800 transition hover:border-orange-500 hover:bg-orange-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/50">
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.4 12.2a2 2 0 002 1.6h8.8a2 2 0 002-1.6L22 8H6"/><path stroke-linecap="round" d="M12 10v6m-3-3h6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                                                    {{ __('Add to cart') }}
                                                </button>
                                                <button type="submit" name="buy_now" value="1" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-orange-600 px-2.5 py-2.5 text-xs font-bold text-white transition hover:bg-orange-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/50">
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4M12 3l2.4 1.7 2.9-.1.9 2.7 2.3 1.8-1 2.7.6 2.8-2.5 1.5-1.3 2.6-2.9-.5L12 21l-2.4-1.7-2.9.1-.9-2.7-2.3-1.8 1-2.7-.6-2.8 2.5-1.5 1.3-2.6 2.9.5L12 3Z"/></svg>
                                                    {{ __('Buy now') }}
                                                </button>
                                            </form>
                                            @endif
                                        @else
                                            <p class="mt-4 rounded-xl bg-slate-100 px-3 py-2 text-center text-xs font-semibold text-slate-500">{{ __('Out of stock') }}</p>
                                        @endif
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div x-cloak x-show="!products.some((product) => matches(product))" class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                        <p class="font-bold text-slate-900">{{ __('No products found') }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ __('Try another keyword or choose a different category.') }}</p>
                    </div>

                    @if ($hasDemoProducts)
                        <p class="mt-6 text-center text-xs text-slate-500">{{ __('Some products are demo examples and will be replaced with vendor listings.') }}</p>
                    @endif
                </div>
            </section>

            <section id="fonctionnement" class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 sm:py-16">
                <div class="rounded-[2rem] bg-slate-950 px-6 py-10 text-white sm:px-10 lg:px-14 lg:py-12">
                    <div class="grid gap-10 lg:grid-cols-[0.9fr_1.1fr] lg:items-center">
                        <div>
                            <p class="text-sm font-bold uppercase tracking-[0.18em] text-orange-300">{{ __('Easy as can be') }}</p>
                            <h2 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">{{ __('Local shopping, one click away.') }}</h2>
                            <p class="mt-4 max-w-lg leading-7 text-slate-300">{{ __('Somba Market brings buyers and local vendors together to make every discovery easier.') }}</p>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="mt-7 inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-orange-700 transition hover:bg-orange-50">
                                    {{ __('Join Somba Market') }}
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                                </a>
                            @endif
                        </div>
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-orange-500/20 text-orange-200" aria-hidden="true">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                                </span>
                                <h3 class="mt-5 font-bold">{{ __('Explore') }}</h3>
                                <p class="mt-2 text-sm leading-6 text-slate-300">{{ __('Browse categories and find what you need.') }}</p>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-orange-500/20 text-orange-200" aria-hidden="true">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 5h16v14H4zM8 9h8M8 13h5"/></svg>
                                </span>
                                <h3 class="mt-5 font-bold">{{ __('Choose') }}</h3>
                                <p class="mt-2 text-sm leading-6 text-slate-300">{{ __('Discover products and the vendors behind them.') }}</p>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-orange-500/20 text-orange-200" aria-hidden="true">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 12 4 4L19 6"/></svg>
                                </span>
                                <h3 class="mt-5 font-bold">{{ __('Join us') }}</h3>
                                <p class="mt-2 text-sm leading-6 text-slate-300">{{ __('Create an account to get started.') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t border-slate-100 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-5 px-4 py-7 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8">
                <a href="#accueil" class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-orange-600 text-sm font-extrabold text-white">S</span>
                    <span class="font-bold text-slate-900">{{ config('app.name', 'Somba Market') }}</span>
                </a>
                <p class="text-sm text-slate-500">{{ __('The market close to you.') }}</p>
                <div class="flex flex-col gap-1 text-sm text-slate-500">
                    @if ($platformSettings['support_email'])
                        <a href="mailto:{{ $platformSettings['support_email'] }}" class="hover:text-orange-600">{{ $platformSettings['support_email'] }}</a>
                    @endif
                    @if ($platformSettings['support_phone'])
                        <a href="tel:{{ $platformSettings['support_phone'] }}" class="hover:text-orange-600">{{ $platformSettings['support_phone'] }}</a>
                    @endif
                    @if ($platformSettings['support_address'])
                        <span>{{ $platformSettings['support_address'] }}</span>
                    @endif
                </div>
                <div class="flex gap-5 text-sm font-medium text-slate-600">
                    <a href="#boutique" class="transition hover:text-orange-600">{{ __('Shop') }}</a>
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="transition hover:text-orange-600">{{ __('Log In') }}</a>
                    @endif
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="transition hover:text-orange-600">{{ __('Sign Up') }}</a>
                    @endif
                </div>
            </div>
            <p class="border-t border-slate-100 py-4 text-center text-xs text-slate-400">© {{ date('Y') }} {{ config('app.name', 'Somba Market') }}. @if ($hasDemoProducts) {{ __('Demo catalog.') }} @endif</p>
        </footer>
    </body>
</html>
