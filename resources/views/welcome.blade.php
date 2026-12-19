<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="{{ __('Discover Somba Market, an online marketplace for products and local shops.') }}">
        <meta name="theme-color" content="#f97316">
        @include('components.pwa-head')
        <title>{{ config('app.name', 'Somba Market') }} — {{ __('The market close to you.') }}</title>
        <link rel="preconnect" href="https://images.unsplash.com">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="public-market min-h-screen bg-white text-slate-900 antialiased">
        @include('components.public-navigation')

        <main
            x-data="publicCatalog(@js($products), @js(__('All')), @js($activeCategory), @js($categorySlugs), @js($activeSearch), @js($favoriteSlugs), @js(auth()->user()?->hasRole('customer') ?? false), @js(route('customer.favorites.store', ['type' => 'product', 'slug' => '__slug__'])), @js(route('customer.favorites.destroy', ['type' => 'product', 'slug' => '__slug__'])), @js(__('Unable to sync favorites. Try again.')))"
            x-on:somba-category.window="activeCategory = $event.detail"
        >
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
                        <div class="mt-5" data-reveal>
                            <x-drc-location-badge :location="$detectedLocation" :has-coordinates="$hasLocation" />
                            <p class="mt-2 text-xs text-slate-500">{{ __('Allow browser location to show services and shops near your city. Coordinates stay in your session.') }}</p>
                        </div>
                        <form method="GET" action="{{ route('home') }}" class="mt-7 max-w-2xl">
                            <input type="hidden" name="category" value="{{ $activeCategorySlug }}">
                            <input type="hidden" name="city" value="{{ $activeCity }}">
                            <label for="marketplace-search" class="mb-2 block text-sm font-bold text-slate-800">{{ __('What are you looking for today?') }}</label>
                            <div class="flex flex-col gap-2 rounded-2xl border border-orange-200 bg-white p-2 shadow-lg shadow-orange-900/5 sm:flex-row">
                                <span class="flex min-w-0 flex-1 items-center gap-3 px-3">
                                    <svg class="h-5 w-5 shrink-0 text-orange-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                                    <input id="marketplace-search" type="search" name="q" value="{{ $activeSearch }}" maxlength="120" placeholder="{{ __('Search products, stores, or categories') }}" class="w-full border-0 bg-transparent py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0">
                                </span>
                                <button type="submit" class="sombra-btn-primary justify-center rounded-xl px-6 py-3">{{ __('Search') }}</button>
                            </div>
                            @if ($hasLocation)
                                <p class="mt-2 text-xs font-medium text-emerald-700">{{ __('Results are ordered by distance from your location.') }}</p>
                            @endif
                        </form>
                        <div class="mt-8 flex flex-wrap gap-3">
                            <a href="#boutique" class="sombra-btn-primary gap-2 rounded-xl px-5 py-3">
                                {{ __('Explore the shop') }}
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </a>
                            @guest
                                <button type="button" x-on:click="$dispatch('somba-auth', 'register')" class="sombra-btn-secondary rounded-xl px-5 py-3">{{ __('Create account') }}</button>
                            @endguest
                            <a href="#services-locaux" class="sombra-btn-secondary gap-2 rounded-xl px-5 py-3">
                                {{ __('Browse local services') }}
                                <span aria-hidden="true">→</span>
                            </a>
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

                    <div
                        class="relative mx-auto w-full max-w-xl"
                        data-reveal
                        x-data="heroShowcase(@js([
                            [
                                'image' => 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=1400&q=82',
                                'alt' => __('A market stall with fresh, colorful produce'),
                                'eyebrow' => __('Great finds start here'),
                                'title' => __('A selection for you'),
                            ],
                            [
                                'image' => 'https://images.unsplash.com/photo-1555529669-e69e7aa0ba9a?auto=format&fit=crop&w=1400&q=82',
                                'alt' => __('A welcoming local shop with a curated selection'),
                                'eyebrow' => __('Your neighborhood, connected'),
                                'title' => __('Shop local with confidence'),
                            ],
                            [
                                'image' => 'https://images.unsplash.com/photo-1504307651254-35680f356dfd?auto=format&fit=crop&w=1400&q=82',
                                'alt' => __('A local professional at work on a home improvement project'),
                                'eyebrow' => __('Local skills, real people'),
                                'title' => __('Find help for your next project'),
                            ],
                        ]))"
                        x-on:mouseenter="isHovered = true"
                        x-on:mouseleave="isHovered = false"
                        x-on:focusin="isFocused = true"
                        x-on:focusout="if (!$el.contains($event.relatedTarget)) isFocused = false"
                    >
                        <div class="absolute -left-8 top-10 h-40 w-40 rounded-full bg-amber-200/70 blur-3xl"></div>
                        <div class="absolute -bottom-8 -right-6 h-48 w-48 rounded-full bg-orange-300/60 blur-3xl"></div>
                        <div class="relative overflow-hidden rounded-[2rem] bg-slate-200 shadow-2xl shadow-orange-900/10">
                            <img
                                x-bind:src="slides[activeIndex].image"
                                x-bind:alt="slides[activeIndex].alt"
                                src="https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=1400&q=82"
                                alt="{{ __('A market stall with fresh, colorful produce') }}"
                                fetchpriority="high"
                                decoding="async"
                                class="somba-hero-image h-[340px] w-full object-cover transition-opacity duration-500 sm:h-[440px]"
                                x-bind:class="isChanging ? 'opacity-70' : 'opacity-100'"
                            >
                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950/75 via-slate-950/5 to-transparent"></div>
                            <div class="absolute inset-x-0 bottom-0 flex items-end justify-between gap-4 p-5 text-white sm:p-7">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-white/80" x-text="slides[activeIndex].eyebrow">{{ __('Great finds start here') }}</p>
                                    <p class="mt-1 text-xl font-bold sm:text-2xl" x-text="slides[activeIndex].title">{{ __('A selection for you') }}</p>
                                    <div class="mt-4 flex items-center gap-2" role="group" aria-label="{{ __('Choose a featured image') }}">
                                        <template x-for="(slide, index) in slides" :key="slide.image">
                                            <button
                                                type="button"
                                                x-on:click="goTo(index)"
                                                x-bind:aria-label="`{{ __('Show image') }} ${index + 1}`"
                                                x-bind:aria-current="activeIndex === index ? 'true' : null"
                                                x-bind:class="activeIndex === index ? 'w-7 bg-white' : 'w-2 bg-white/55 hover:bg-white/80'"
                                                class="h-2 rounded-full transition-all duration-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-slate-900"
                                            ></button>
                                        </template>
                                    </div>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <button
                                        type="button"
                                        x-on:click="isUserPaused = !isUserPaused"
                                        x-bind:aria-label="isUserPaused ? @js(__('Play carousel')) : @js(__('Pause carousel'))"
                                        x-bind:title="isUserPaused ? @js(__('Play carousel')) : @js(__('Pause carousel'))"
                                        class="flex h-10 w-10 items-center justify-center rounded-full border border-white/30 bg-slate-950/25 text-white backdrop-blur-md transition hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                                    >
                                        <svg x-show="!isUserPaused" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5h4v14H7zM15 5h4v14h-4z"/></svg>
                                        <svg x-cloak x-show="isUserPaused" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                    </button>
                                    <button type="button" x-on:click="previous" aria-label="{{ __('Previous image') }}" class="flex h-10 w-10 items-center justify-center rounded-full border border-white/30 bg-slate-950/25 text-white backdrop-blur-md transition hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                                    </button>
                                    <button type="button" x-on:click="next" aria-label="{{ __('Next image') }}" class="flex h-10 w-10 items-center justify-center rounded-full border border-white/30 bg-slate-950/25 text-white backdrop-blur-md transition hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="somba-hero-float absolute -bottom-5 left-4 rounded-2xl border border-slate-100 bg-white p-3.5 shadow-xl sm:-left-5 sm:p-4">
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

            <section id="stories-locales" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8" data-reveal>
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="sombra-section-title">{{ __('Stories from your neighborhood') }}</p>
                        <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">{{ __('Kinshasa, closer to your everyday life') }}</h2>
                        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">{{ __('Local highlights help you explore published shops and services. Availability depends on each seller.') }}</p>
                    </div>
                    <span class="rounded-full border border-orange-200 bg-orange-50 px-3 py-1.5 text-xs font-bold text-orange-800">{{ __('Local pilot') }} · {{ __('Mont-Ngafula') }} / {{ __('Ngaliema') }}</span>
                </div>

                <div class="mt-6 grid gap-4 md:grid-cols-3">
                    <article class="group relative overflow-hidden rounded-3xl bg-gradient-to-br from-orange-600 to-rose-700 p-6 text-white shadow-lg transition duration-300 hover:-translate-y-1 hover:shadow-xl" data-reveal>
                        <span class="inline-flex h-12 w-12 items-center justify-center rounded-full border-2 border-white/80 bg-white/15 text-sm font-black ring-4 ring-white/20" aria-hidden="true">MN</span>
                        <p class="mt-5 text-xs font-bold uppercase tracking-[0.18em] text-orange-100">{{ __('Mont-Ngafula') }}</p>
                        <h3 class="mt-2 text-xl font-extrabold">{{ __('Start close to home') }}</h3>
                        <p class="mt-2 text-sm leading-6 text-white/85">{{ __('Browse the products and services that local businesses have published, and check each listing for current details.') }}</p>
                        <a href="#boutique" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-white underline decoration-white/50 underline-offset-4 transition group-hover:decoration-white">{{ __('Explore the shop') }} <span aria-hidden="true">→</span></a>
                    </article>

                    <article class="group relative overflow-hidden rounded-3xl bg-gradient-to-br from-sky-700 to-indigo-800 p-6 text-white shadow-lg transition duration-300 hover:-translate-y-1 hover:shadow-xl" data-reveal>
                        <span class="inline-flex h-12 w-12 items-center justify-center rounded-full border-2 border-white/80 bg-white/15 text-sm font-black ring-4 ring-white/20" aria-hidden="true">P</span>
                        <p class="mt-5 text-xs font-bold uppercase tracking-[0.18em] text-sky-100">{{ __('Pompage · Ngaliema') }}</p>
                        <h3 class="mt-2 text-xl font-extrabold">{{ __('Find what you need nearby') }}</h3>
                        <p class="mt-2 text-sm leading-6 text-white/85">{{ __('Use search and optional location detection to find listings around your area. Your precise location is not shown publicly.') }}</p>
                        <a href="#services-locaux" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-white underline decoration-white/50 underline-offset-4 transition group-hover:decoration-white">{{ __('Browse local services') }} <span aria-hidden="true">→</span></a>
                    </article>

                    <article class="group relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-700 to-teal-800 p-6 text-white shadow-lg transition duration-300 hover:-translate-y-1 hover:shadow-xl" data-reveal>
                        <span class="inline-flex h-12 w-12 items-center justify-center rounded-full border-2 border-white/80 bg-white/15 text-sm font-black ring-4 ring-white/20" aria-hidden="true">K</span>
                        <p class="mt-5 text-xs font-bold uppercase tracking-[0.18em] text-emerald-100">{{ __('Kinshasa') }}</p>
                        <h3 class="mt-2 text-xl font-extrabold">{{ __('A marketplace growing with the city') }}</h3>
                        <p class="mt-2 text-sm leading-6 text-white/85">{{ __('Compare published products from participating shops. Prices, stock, and delivery arrangements are confirmed with each seller.') }}</p>
                        <a href="{{ route('home') }}#boutiques" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-white underline decoration-white/50 underline-offset-4 transition group-hover:decoration-white">{{ __('Discover local stores') }} <span aria-hidden="true">→</span></a>
                    </article>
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

                    <div class="mt-5 flex flex-wrap items-end gap-3" x-data="autoLocation(@js($hasLocation))" data-form-error="{{ __('Location detection could not start. Reload the page and retry.') }}" data-disabled-message="{{ __('Automatic location detection is paused. Use Detect my location to resume.') }}">
                        <form method="GET" action="{{ route('home') }}" class="flex flex-wrap items-end gap-2">
                            <input type="hidden" name="category" x-bind:value="categorySlugs[activeCategory] || ''" value="{{ $activeCategorySlug }}">
                            <input type="hidden" name="q" value="{{ $activeSearch }}">
                            <label class="block">
                                <span class="mb-1 block text-xs font-semibold text-slate-600">{{ __('Filter by city') }}</span>
                                <select name="city" class="sombra-input min-w-48 rounded-xl bg-white py-2.5">
                                    <option value="">{{ __('All cities') }}</option>
                                    @foreach ($cityOptions as $city)
                                        <option value="{{ $city }}" @selected($activeCity === $city)>{{ $city }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-semibold text-slate-600">{{ __('Minimum price') }}</span>
                                <input x-ref="minPrice" type="number" name="min_price" min="0" step="0.01" value="{{ $activeFilters['min_price'] }}" class="sombra-input w-32 rounded-xl bg-white py-2.5">
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-semibold text-slate-600">{{ __('Maximum price') }}</span>
                                <input x-ref="maxPrice" type="number" name="max_price" min="0" step="0.01" value="{{ $activeFilters['max_price'] }}" class="sombra-input w-32 rounded-xl bg-white py-2.5">
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-semibold text-slate-600">{{ __('Currency') }}</span>
                                <select name="currency" x-bind:required="$refs.minPrice.value !== '' || $refs.maxPrice.value !== ''" class="sombra-input rounded-xl bg-white py-2.5">
                                    <option value="">{{ __('All currencies') }}</option>
                                    @foreach ($currencyOptions as $currency)
                                        <option value="{{ $currency }}" @selected($activeFilters['currency'] === $currency)>{{ $currency }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-semibold text-slate-600">{{ __('Sort by') }}</span>
                                <select name="sort" class="sombra-input rounded-xl bg-white py-2.5">
                                    <option value="relevance" @selected($activeFilters['sort'] === 'relevance')>{{ __('Relevance') }}</option>
                                    <option value="price_asc" @selected($activeFilters['sort'] === 'price_asc')>{{ __('Lowest price') }}</option>
                                    <option value="price_desc" @selected($activeFilters['sort'] === 'price_desc')>{{ __('Highest price') }}</option>
                                </select>
                            </label>
                            <label class="flex items-center gap-2 pb-3 text-sm font-semibold text-slate-700">
                                <input type="checkbox" name="in_stock" value="1" @checked($activeFilters['in_stock']) class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                                {{ __('Only in stock') }}
                            </label>
                            <button type="submit" class="sombra-btn-secondary rounded-xl px-4 py-2.5">{{ __('Apply filter') }}</button>
                        </form>

                        <form
                            method="POST"
                            action="{{ route('catalog.location.store') }}"
                            data-denied-message="{{ __('Location access was denied. Enable it in your browser settings and retry.') }}"
                            data-unavailable-message="{{ __('Your location is unavailable. Check your browser settings and retry.') }}"
                            x-on:submit.prevent="detectLocation($el)"
                            x-ref="locationForm"
                            class="contents"
                        >
                            @csrf
                            <input type="hidden" name="latitude">
                            <input type="hidden" name="longitude">
                            <input type="hidden" name="city" value="{{ $activeCity }}">
                            <input type="hidden" name="category" x-bind:value="categorySlugs[activeCategory] || ''" value="{{ $activeCategorySlug }}">
                            <input type="hidden" name="q" value="{{ $activeSearch }}">
                            <input type="hidden" name="min_price" value="{{ $activeFilters['min_price'] }}">
                            <input type="hidden" name="max_price" value="{{ $activeFilters['max_price'] }}">
                            <input type="hidden" name="currency" value="{{ $activeFilters['currency'] }}">
                            <input type="hidden" name="sort" value="{{ $activeFilters['sort'] }}">
                            @if ($activeFilters['in_stock'])
                                <input type="hidden" name="in_stock" value="1">
                            @endif
                            <button type="submit" class="sombra-btn-primary rounded-xl px-4 py-2.5">{{ __('Detect my location') }}</button>
                        </form>

                        @if ($hasLocation)
                            <form method="POST" action="{{ route('catalog.location.destroy') }}" data-confirmation data-confirm-title="{{ __('Clear saved location') }}" data-confirm-message="{{ __('This removes your saved location and pauses automatic location detection.') }}" data-confirm-item="{{ $activeCity }}" data-confirm-label="{{ __('Clear location') }}" x-on:submit="if (!$event.defaultPrevented) disableLocation()">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="city" value="{{ $activeCity }}">
                                <input type="hidden" name="category" value="{{ $activeCategorySlug }}">
                                <input type="hidden" name="q" value="{{ $activeSearch }}">
                                <input type="hidden" name="min_price" value="{{ $activeFilters['min_price'] }}">
                                <input type="hidden" name="max_price" value="{{ $activeFilters['max_price'] }}">
                                <input type="hidden" name="currency" value="{{ $activeFilters['currency'] }}">
                                <input type="hidden" name="sort" value="{{ $activeFilters['sort'] }}">
                                @if ($activeFilters['in_stock'])
                                    <input type="hidden" name="in_stock" value="1">
                                @endif
                                <button type="submit" class="sombra-btn-secondary rounded-xl px-4 py-2.5">{{ __('Clear location') }}</button>
                            </form>
                            @if ($activeFilters['sort'] === 'relevance')
                                <span class="text-sm font-medium text-emerald-700">{{ __('Sorting by distance') }}</span>
                            @endif
                        @endif
                        <p x-cloak x-show="isLocating" role="status" class="basis-full text-sm font-medium text-sky-800">{{ __('Detecting your city...') }}</p>
                        <p x-cloak x-show="locationMessage" x-text="locationMessage" role="alert" class="basis-full text-sm text-rose-700"></p>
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

                    @if (count($featuredProducts) > 0)
                        <div x-show="products.some((product) => product.is_featured && matches(product))" class="mt-6">
                            <div class="mb-4 flex items-end justify-between gap-3">
                                <div>
                                    <h3 class="text-xl font-extrabold text-slate-950">{{ __('Featured products') }}</h3>
                                    <p class="mt-1 text-sm text-slate-600">{{ __('Handpicked local products, shown first.') }}</p>
                                </div>
                            </div>
                            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                                @foreach ($featuredProducts as $product)
                                    <x-public-product-card :product="$product" />
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if (count($regularProducts) > 0)
                        <div x-show="products.some((product) => !product.is_featured && matches(product))" class="mt-8">
                            <h3 class="mb-4 text-xl font-extrabold text-slate-950">{{ count($featuredProducts) > 0 ? __('More products') : __('Today’s picks') }}</h3>
                            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                                @foreach ($regularProducts as $product)
                                    <x-public-product-card :product="$product" />
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div x-cloak x-show="!products.some((product) => matches(product))" class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                        <p class="font-bold text-slate-900">{{ __('No products found') }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ __('Try another keyword or choose a different category.') }}</p>
                    </div>

                    @if ($productPaginator->hasPages())
                        <div class="mt-8">
                            {{ $productPaginator->links() }}
                        </div>
                    @endif

                    @if ($hasDemoProducts)
                        <p class="mt-6 text-center text-xs text-slate-500">{{ __('Some products are demo examples and will be replaced with vendor listings.') }}</p>
                    @endif
                </div>
            </section>

            <section id="services-locaux" class="scroll-mt-24 bg-gradient-to-br from-sky-50 via-white to-orange-50 py-14 sm:py-16" data-reveal>
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <p class="sombra-section-title">{{ __('Local expertise') }}</p>
                            <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">
                                {{ $detectedLocation ? __('Services near :city', ['city' => $detectedLocation['city']]) : __('Services across the DRC') }}
                            </h2>
                            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">{{ __('Discover useful services offered by local businesses, from repairs and tailoring to home projects.') }}</p>
                        </div>
                        <a href="{{ route('services.index') }}" class="sombra-btn-primary shrink-0 rounded-xl px-5 py-3">{{ __('Explore all services') }} <span class="ml-2" aria-hidden="true">→</span></a>
                    </div>

                    @if ($showingNationalServices)
                        <p class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900">
                            {{ __('There are no services listed in your province yet. Here are other services available across the DRC.') }}
                        </p>
                    @endif

                    @if ($featuredServices->isNotEmpty())
                        <div class="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach ($featuredServices as $service)
                                <article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-sky-100 bg-white p-5 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-orange-200 hover:shadow-xl" data-reveal style="transition-delay: {{ $loop->index * 65 }}ms">
                                    <div class="flex items-start justify-between gap-3">
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-sky-800 transition group-hover:bg-orange-50 group-hover:text-orange-700" aria-hidden="true">
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M3 20h18M5 20V8l7-4 7 4v12M9 20v-6h6v6M8 9h.01M12 9h.01M16 9h.01"/></svg>
                                        </span>
                                        @if ($service->is_featured)
                                            <span class="rounded-full bg-orange-50 px-2.5 py-1 text-[11px] font-bold text-orange-800">{{ __('Featured') }}</span>
                                        @endif
                                    </div>
                                    <p class="mt-4 text-xs font-bold uppercase tracking-wider text-slate-500">{{ collect([$service->store->city, $service->store->province])->filter()->join(' · ') }}</p>
                                    <h3 class="mt-1 text-lg font-extrabold text-slate-950">{{ $service->name }}</h3>
                                    @if ($service->category)
                                        <p class="mt-1 text-sm font-medium text-sky-800">{{ __($service->category->name) }}</p>
                                    @endif
                                    <p class="mt-3 line-clamp-3 flex-1 text-sm leading-6 text-slate-600">{{ $service->description }}</p>
                                    <div class="mt-5 flex items-center justify-between gap-3 border-t border-slate-100 pt-4">
                                        <span class="text-sm font-extrabold text-slate-900">
                                            {{ $service->price === null ? __('Request a quote') : number_format((float) $service->price, 0, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',').' '.$service->currency }}
                                        </span>
                                        <a href="{{ route('services.show', $service) }}" aria-label="{{ __('View service') }}: {{ $service->name }}" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-950 text-white transition group-hover:bg-orange-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="mt-7 rounded-2xl border border-dashed border-sky-200 bg-white/80 p-8 text-center">
                            <p class="font-bold text-slate-900">{{ __('Services will appear here as local providers join Somba Market.') }}</p>
                            <p class="mt-2 text-sm text-slate-600">{{ __('Your location helps us prioritize providers in your province.') }}</p>
                        </div>
                    @endif
                </div>
            </section>

            <section id="favoris" class="scroll-mt-24 mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="sombra-section-title">{{ __('Your shortlist') }}</p>
                        <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-950">{{ __('Your favorites') }}</h2>
                        <p class="mt-1 text-sm text-slate-600">{{ auth()->user()?->hasRole('customer') ? __('Saved to your account when signed in.') : __('Saved on this device for your next visit.') }}</p>
                    </div>
                    @auth
                        @if (auth()->user()->hasRole('customer'))
                            <a href="{{ route('customer.favorites.index') }}" class="text-sm font-bold text-orange-700 hover:text-orange-900">{{ __('Manage all favorites') }} →</a>
                        @endif
                    @endauth
                    <a href="#boutique" class="text-sm font-bold text-orange-700 hover:text-orange-900">{{ __('Keep exploring') }} →</a>
                </div>
                <div x-cloak x-show="products.some((product) => isFavorite(product.slug))" class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($products as $product)
                        <x-public-product-card :product="$product" :favorites-only="true" />
                    @endforeach
                </div>
                <p x-cloak x-show="favoriteMessage" x-text="favoriteMessage" role="alert" class="mt-4 rounded-xl bg-rose-50 p-3 text-sm text-rose-800"></p>
                <div x-cloak x-show="!products.some((product) => isFavorite(product.slug))" class="mt-5 rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center">
                    <p class="font-bold text-slate-900">{{ __('No favorites yet') }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ auth()->user()?->hasRole('customer') ? __('Tap the heart to save an item to your account.') : __('Tap the heart on a product to save it here on this device.') }}</p>
                    <a href="#boutique" class="sombra-btn-secondary mt-4 inline-flex rounded-xl px-4 py-2.5">{{ __('Browse products') }}</a>
                </div>
            </section>

            <section id="boutiques" class="scroll-mt-24 bg-white py-14 sm:py-16">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="sombra-section-title">{{ __('Explore stores') }}</p>
                            <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">
                                @if ($hasLocation)
                                    {{ __('Nearby stores') }}
                                @elseif ($activeCity !== '')
                                    {{ __('Stores in :city', ['city' => $activeCity]) }}
                                @else
                                    {{ __('Discover local stores') }}
                                @endif
                            </h2>
                            <p class="mt-2 text-sm text-slate-600">{{ $hasLocation ? __('Stores with a location are shown first by distance.') : __('Open a store to see its products, address, and contact details.') }}</p>
                        </div>
                        @if ($hasLocation)
                            <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-800">{{ __('Location enabled') }}</span>
                        @endif
                    </div>

                    @if (count($nearbyStores) > 0)
                        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach ($nearbyStores as $store)
                                <article class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:border-orange-200 hover:shadow-xl" data-reveal style="transition-delay: {{ $loop->index * 55 }}ms">
                                    <a href="{{ route('stores.show', $store['slug']) }}" class="block">
                                        @if ($store['preview_image'])
                                            <img src="{{ $store['preview_image'] }}" alt="{{ $store['name'] }}" loading="lazy" class="h-40 w-full object-cover transition duration-500 group-hover:scale-105">
                                        @else
                                            <div class="flex h-40 items-center justify-center bg-gradient-to-br from-orange-100 to-amber-50 text-4xl font-black text-orange-700" aria-hidden="true">{{ mb_substr($store['name'], 0, 1) }}</div>
                                        @endif
                                        <div class="p-4">
                                            <div class="flex items-start justify-between gap-2">
                                                <h3 class="font-extrabold text-slate-950 group-hover:text-orange-700">{{ $store['name'] }}</h3>
                                                <span class="shrink-0 rounded-full bg-orange-50 px-2.5 py-1 text-[11px] font-bold text-orange-800">{{ trans_choice(':count product|:count products', $store['products_count'], ['count' => $store['products_count']]) }}</span>
                                            </div>
                                            <p class="mt-2 min-h-5 text-sm text-slate-500">{{ collect([$store['city'], $store['address']])->filter()->join(' · ') ?: __('Location not provided') }}</p>
                                            @if ($store['distance_km'] !== null)
                                                <p class="mt-2 text-xs font-bold text-emerald-700">{{ number_format($store['distance_km'], 1, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} {{ __('km away') }}</p>
                                            @endif
                                            <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-orange-700">{{ __('View store') }} <span aria-hidden="true">→</span></span>
                                        </div>
                                    </a>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center">
                            <p class="font-bold text-slate-900">{{ __('No stores found for this location yet.') }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ __('Try another city or browse all products.') }}</p>
                        </div>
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
                            @guest
                                <button type="button" x-on:click="$dispatch('somba-auth', 'register')" class="mt-7 inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-orange-700 transition hover:bg-orange-50">
                                    {{ __('Create your customer account') }}
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                                </button>
                            @endguest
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

        <footer x-data="{}" class="border-t border-slate-100 bg-white">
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
                    @guest
                        <button type="button" x-on:click="$dispatch('somba-auth', 'login')" class="transition hover:text-orange-600">{{ __('Log In') }}</button>
                        <button type="button" x-on:click="$dispatch('somba-auth', 'register')" class="transition hover:text-orange-600">{{ __('Create account') }}</button>
                    @endguest
                </div>
            </div>
            <p class="border-t border-slate-100 py-4 text-center text-xs text-slate-400">© {{ date('Y') }} {{ config('app.name', 'Somba Market') }}. @if ($hasDemoProducts) {{ __('Demo catalog.') }} @endif</p>
        </footer>
    </body>
</html>
