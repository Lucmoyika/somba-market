<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="{{ __('Discover Somba Market, an online marketplace for products and local shops.') }}">
        <meta name="theme-color" content="#4f46e5">
        <title>{{ config('app.name', 'Somba Market') }} — {{ __('The market close to you.') }}</title>
        <link rel="preconnect" href="https://images.unsplash.com">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-white text-slate-900 antialiased">
        <header class="border-b border-slate-100 bg-white">
            <nav class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8" aria-label="{{ __('Main navigation') }}">
                <a href="#accueil" class="flex items-center gap-3" aria-label="{{ __('Somba Market home') }}">
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-indigo-600 text-lg font-extrabold text-white shadow-lg shadow-indigo-600/20">S</span>
                    <span>
                        <span class="block text-lg font-extrabold tracking-tight text-slate-950">{{ config('app.name', 'Somba Market') }}</span>
                        <span class="block text-xs text-slate-500">{{ __('The market close to you.') }}</span>
                    </span>
                </a>

                <div class="order-3 flex w-full items-center gap-5 overflow-x-auto whitespace-nowrap text-sm font-medium text-slate-600 sm:order-none sm:w-auto">
                    <a href="#accueil" class="transition hover:text-indigo-600">{{ __('Home') }}</a>
                    <a href="#boutique" class="transition hover:text-indigo-600">{{ __('Shop') }}</a>
                    <a href="#categories" class="transition hover:text-indigo-600">{{ __('Categories') }}</a>
                    <a href="#fonctionnement" class="transition hover:text-indigo-600">{{ __('How it works') }}</a>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-indigo-600 sm:px-4">{{ __('Log In') }}</a>
                    @endif
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="sombra-btn-primary rounded-xl px-4 py-2.5">{{ __('Create account') }}</a>
                    @endif
                    <a href="{{ route('cart.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-indigo-200 hover:text-indigo-700" aria-label="{{ __('Cart') }} ({{ array_sum(array_map('intval', session('cart', []))) }})">
                        {{ __('Cart') }}
                        <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-indigo-100 px-1 text-xs font-bold text-indigo-700">{{ array_sum(array_map('intval', session('cart', []))) }}</span>
                    </a>
                    <div class="flex gap-1 rounded-xl border border-slate-200 px-2 py-2 text-xs font-bold">
                        <a href="{{ route('locale.switch', 'fr') }}" aria-label="{{ __('French') }}" class="{{ app()->getLocale() === 'fr' ? 'text-indigo-700' : 'text-slate-500' }}">FR</a>
                        <span class="text-slate-300">|</span>
                        <a href="{{ route('locale.switch', 'en') }}" aria-label="{{ __('English') }}" class="{{ app()->getLocale() === 'en' ? 'text-indigo-700' : 'text-slate-500' }}">EN</a>
                    </div>
                </div>
            </nav>
        </header>

        <main>
            <section id="accueil" class="overflow-hidden bg-indigo-50/60">
                <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-[1fr_0.95fr] lg:items-center lg:px-8 lg:py-20">
                    <div class="relative z-10">
                        <p class="inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-white px-3.5 py-2 text-xs font-bold uppercase tracking-[0.16em] text-indigo-700 shadow-sm">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                            {{ __('Local shopping, made simple') }}
                        </p>
                        <h1 class="mt-6 max-w-2xl text-4xl font-extrabold leading-tight tracking-tight text-slate-950 sm:text-5xl lg:text-6xl">
                            {{ __('Everything you love,') }} <span class="text-indigo-600">{{ __('close to home.') }}</span>
                        </h1>
                        <p class="mt-5 max-w-xl text-base leading-7 text-slate-600 sm:text-lg sm:leading-8">
                            {{ __('Discover products from local shops, compare offers, and find your next favorite.') }}
                        </p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            <a href="#boutique" class="sombra-btn-primary gap-2 rounded-xl px-5 py-3">
                                {{ __('Explore the shop') }}
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="sombra-btn-secondary rounded-xl px-5 py-3">{{ __('Sell on Somba') }}</a>
                            @endif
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
                        <div class="absolute -bottom-8 -right-6 h-48 w-48 rounded-full bg-indigo-300/60 blur-3xl"></div>
                        <div class="relative overflow-hidden rounded-[2rem] bg-slate-200 shadow-2xl shadow-indigo-900/10">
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

            <section id="categories" class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="sombra-section-title">{{ __('Discover') }}</p>
                        <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">{{ __('Browse categories') }}</h2>
                    </div>
                    <a href="#boutique" class="inline-flex items-center gap-2 text-sm font-bold text-indigo-600 transition hover:text-indigo-700">
                        {{ __('View the selection') }}
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </a>
                </div>

                <div class="mt-7 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach (array_slice($categories, 1) as $category)
                        <button
                            type="button"
                            x-data
                            x-on:click="$dispatch('somba-category', @js($category)); document.getElementById('boutique').scrollIntoView({ behavior: 'smooth' })"
                            class="group flex min-h-24 items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-left shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-lg hover:shadow-indigo-950/5 sm:p-5"
                        >
                            <span class="font-bold text-slate-800 group-hover:text-indigo-700">{{ $category }}</span>
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 transition group-hover:bg-indigo-600 group-hover:text-white" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </span>
                        </button>
                    @endforeach
                </div>
            </section>

            <section id="boutique" class="bg-slate-50 py-14 sm:py-16">
                <div
                    class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"
                    x-data="{
                        query: '',
                        activeCategory: @js(__('All')),
                        products: @js($products),
                        matches(product) {
                            const term = this.query.trim().toLocaleLowerCase();
                            const text = [product.name, product.category, product.vendor].join(' ').toLocaleLowerCase();
                            return (this.activeCategory === @js(__('All')) || product.category === this.activeCategory) && (!term || text.includes(term));
                        }
                    }"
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
                                x-bind:class="activeCategory === @js($category) ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-200 hover:text-indigo-700'"
                                class="shrink-0 rounded-full border px-4 py-2 text-sm font-semibold transition"
                                x-bind:aria-pressed="activeCategory === @js($category)"
                            >{{ $category }}</button>
                        @endforeach
                    </div>

                    <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($products as $product)
                            <article
                                x-show="matches(@js($product))"
                                class="group overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-xl hover:shadow-slate-900/10"
                            >
                                <div class="relative overflow-hidden bg-slate-100">
                                    <img
                                        src="{{ $product['image'] }}"
                                        alt="{{ $product['alt'] }}"
                                        loading="lazy"
                                        class="h-56 w-full object-cover transition duration-500 group-hover:scale-105"
                                    >
                                    <span class="absolute left-3 top-3 rounded-full bg-white/95 px-3 py-1.5 text-xs font-bold text-indigo-700 shadow-sm">{{ $product['is_demo'] ? __('Demo') : ($product['stock'] > 0 ? __('In stock') : __('Out of stock')) }}</span>
                                    <span class="absolute right-3 top-3 rounded-full bg-white/90 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $product['category'] }}</span>
                                </div>
                                <div class="p-4">
                                    <p class="text-xs font-medium text-slate-500">{{ $product['vendor'] }}</p>
                                    <h3 class="mt-1 truncate font-bold text-slate-900">{{ $product['name'] }}</h3>
                                    <div class="mt-4 flex items-center justify-between gap-3">
                                        <p class="font-extrabold text-slate-950">{{ number_format($product['price'], 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} <span class="text-sm font-semibold text-slate-500">{{ $product['currency'] }}</span></p>
                                        @if ($product['is_demo'])
                                            <span class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-500">{{ __('Sample') }}</span>
                                        @else
                                            <a href="{{ route('products.show', $product['slug']) }}" class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 px-3 py-2 text-xs font-bold text-indigo-700 transition hover:bg-indigo-600 hover:text-white" aria-label="{{ __('Discover :name', ['name' => $product['name']]) }}">
                                                {{ __('Discover') }}
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                                            </a>
                                        @endif
                                    </div>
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
                            <p class="text-sm font-bold uppercase tracking-[0.18em] text-indigo-300">{{ __('Easy as can be') }}</p>
                            <h2 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">{{ __('Local shopping, one click away.') }}</h2>
                            <p class="mt-4 max-w-lg leading-7 text-slate-300">{{ __('Somba Market brings buyers and local vendors together to make every discovery easier.') }}</p>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="mt-7 inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-indigo-700 transition hover:bg-indigo-50">
                                    {{ __('Join Somba Market') }}
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                                </a>
                            @endif
                        </div>
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-500/20 text-indigo-200" aria-hidden="true">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                                </span>
                                <h3 class="mt-5 font-bold">{{ __('Explore') }}</h3>
                                <p class="mt-2 text-sm leading-6 text-slate-300">{{ __('Browse categories and find what you need.') }}</p>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-500/20 text-indigo-200" aria-hidden="true">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 5h16v14H4zM8 9h8M8 13h5"/></svg>
                                </span>
                                <h3 class="mt-5 font-bold">{{ __('Choose') }}</h3>
                                <p class="mt-2 text-sm leading-6 text-slate-300">{{ __('Discover products and the vendors behind them.') }}</p>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-500/20 text-indigo-200" aria-hidden="true">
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
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-sm font-extrabold text-white">S</span>
                    <span class="font-bold text-slate-900">{{ config('app.name', 'Somba Market') }}</span>
                </a>
                <p class="text-sm text-slate-500">{{ __('The market close to you.') }}</p>
                <div class="flex flex-col gap-1 text-sm text-slate-500">
                    @if ($platformSettings['support_email'])
                        <a href="mailto:{{ $platformSettings['support_email'] }}" class="hover:text-indigo-600">{{ $platformSettings['support_email'] }}</a>
                    @endif
                    @if ($platformSettings['support_phone'])
                        <a href="tel:{{ $platformSettings['support_phone'] }}" class="hover:text-indigo-600">{{ $platformSettings['support_phone'] }}</a>
                    @endif
                    @if ($platformSettings['support_address'])
                        <span>{{ $platformSettings['support_address'] }}</span>
                    @endif
                </div>
                <div class="flex gap-5 text-sm font-medium text-slate-600">
                    <a href="#boutique" class="transition hover:text-indigo-600">{{ __('Shop') }}</a>
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="transition hover:text-indigo-600">{{ __('Log In') }}</a>
                    @endif
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="transition hover:text-indigo-600">{{ __('Sign Up') }}</a>
                    @endif
                </div>
            </div>
            <p class="border-t border-slate-100 py-4 text-center text-xs text-slate-400">© {{ date('Y') }} {{ config('app.name', 'Somba Market') }}. @if ($hasDemoProducts) {{ __('Demo catalog.') }} @endif</p>
        </footer>
    </body>
</html>
