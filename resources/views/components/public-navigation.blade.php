@php
    $authUser = auth()->user();
    $cartCount = array_sum(array_map('intval', session('cart', [])));
    $unreadNotificationCount = $authUser?->unreadNotifications()->count() ?? 0;
    $messagesRoute = $authUser?->hasRole('vendor') ? 'vendor.messages.index' : 'customer.messages.index';
    $notificationsRoute = $authUser?->hasRole('vendor') ? 'vendor.notifications.index' : 'customer.notifications.index';
@endphp
<div
    x-data="publicTheme"
    x-on:keydown.escape.window="openMenu = null; mobileOpen = false; closeAuth()"
    x-on:somba-auth.window="openAuth($event.detail)"
    x-effect="document.body.classList.toggle('overflow-hidden', authModalOpen)"
>
@if (app()->environment(['local', 'testing']))
    <p role="status" class="bg-amber-100 px-4 py-2 text-center text-xs font-semibold text-amber-950">
        {{ __('Local test environment: shop names, contacts, prices, and stock are sample data.') }}
    </p>
@endif
<header
    x-on:mouseleave="openMenu = null"
    class="public-header sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 shadow-sm shadow-slate-900/5 backdrop-blur"
>
    <nav class="relative mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-4 sm:h-20 sm:px-6 lg:px-8" aria-label="{{ __('Main navigation') }}">
        <a href="{{ route('home') }}#accueil" class="flex shrink-0 items-center gap-2.5" aria-label="{{ __('Somba Market home') }}">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-orange-600 text-lg font-extrabold text-white shadow-md shadow-orange-600/20">S</span>
            <span>
                <span class="block text-base font-extrabold tracking-tight text-slate-950 sm:text-lg">{{ config('app.name', 'Somba Market') }}</span>
                <span class="hidden text-[11px] leading-4 text-slate-500 sm:block">{{ __('The market close to you.') }}</span>
            </span>
        </a>

        <div class="hidden h-full items-stretch gap-1 lg:flex">
            <a href="{{ route('home') }}#accueil" class="inline-flex items-center rounded-xl px-3 text-sm font-semibold text-slate-700 transition hover:bg-orange-50 hover:text-orange-700">{{ __('Home') }}</a>

            <div class="relative flex items-stretch" x-on:mouseenter="openMenu = 'shop'">
                <button type="button" x-on:click="window.matchMedia('(hover: hover)').matches ? openMenu = 'shop' : toggleMenu('shop')" x-bind:aria-expanded="openMenu === 'shop'" class="inline-flex items-center gap-1 rounded-xl px-3 text-sm font-semibold text-slate-700 transition hover:bg-orange-50 hover:text-orange-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/40">
                    {{ __('Shop') }}
                    <svg class="h-4 w-4 transition-transform duration-200" x-bind:class="openMenu === 'shop' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                </button>
                <div x-cloak x-show="openMenu === 'shop'" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="translate-y-1 opacity-0" x-transition:enter-end="translate-y-0 opacity-100" x-transition:leave="transition ease-in duration-100" x-transition:leave-start="translate-y-0 opacity-100" x-transition:leave-end="translate-y-1 opacity-0" class="absolute left-1/2 top-full z-50 w-[min(90vw,46rem)] -translate-x-1/2 pt-3">
                    <div class="grid grid-cols-2 gap-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl shadow-slate-950/15">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-orange-700">{{ __('Explore') }}</p>
                            <a href="{{ route('home') }}#boutique" class="mt-3 flex items-start gap-3 rounded-xl p-3 transition hover:bg-orange-50">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-orange-100 text-orange-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 3h2l2.4 12.2a2 2 0 002 1.6h8.8a2 2 0 002-1.6L22 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg></span>
                                <span><span class="block text-sm font-bold text-slate-900">{{ __('All products') }}</span><span class="mt-1 block text-xs text-slate-500">{{ __('Explore products from local stores.') }}</span></span>
                            </a>
                            <a href="{{ route('home') }}#categories" class="mt-1 flex items-start gap-3 rounded-xl p-3 transition hover:bg-orange-50">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5h7v7H4zM13 5h7v7h-7zM4 14h7v7H4zM13 14h7v7h-7z"/></svg></span>
                                <span><span class="block text-sm font-bold text-slate-900">{{ __('Browse categories') }}</span><span class="mt-1 block text-xs text-slate-500">{{ __('Find the right section faster.') }}</span></span>
                            </a>
                            <a href="{{ route('home') }}#boutiques" class="mt-1 flex items-start gap-3 rounded-xl p-3 transition hover:bg-orange-50">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 10h18l-2 10H5L3 10Z"/><path d="M5 10 7 4h10l2 6M9 10v10m6-10v10"/></svg></span>
                                <span><span class="block text-sm font-bold text-slate-900">{{ __('Local stores') }}</span><span class="mt-1 block text-xs text-slate-500">{{ __('Find stores, addresses, and directions.') }}</span></span>
                            </a>
                            <a href="{{ route('services.index') }}" class="mt-1 flex items-start gap-3 rounded-xl p-3 transition hover:bg-orange-50">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 19V5m0 14h16M8 15l3-4 3 2 4-6"/><circle cx="18" cy="7" r="1"/></svg></span>
                                <span><span class="block text-sm font-bold text-slate-900">{{ __('Local services') }}</span><span class="mt-1 block text-xs text-slate-500">{{ __('Browse services offered by local stores.') }}</span></span>
                            </a>
                            <a href="{{ route('home') }}#favoris" class="mt-1 flex items-start gap-3 rounded-xl p-3 transition hover:bg-orange-50">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20.8 8.7c0 5.2-8.8 10.1-8.8 10.1S3.2 13.9 3.2 8.7a4.5 4.5 0 018.8-1.2 4.5 4.5 0 018.8 1.2Z"/></svg></span>
                                <span><span class="block text-sm font-bold text-slate-900">{{ __('Your favorites') }}</span><span class="mt-1 block text-xs text-slate-500">{{ __('Keep a shortlist of products you like.') }}</span></span>
                            </a>
                            <a href="{{ route('home') }}#fonctionnement" class="mt-1 flex items-start gap-3 rounded-xl p-3 transition hover:bg-orange-50">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg></span>
                                <span><span class="block text-sm font-bold text-slate-900">{{ __('How it works') }}</span><span class="mt-1 block text-xs text-slate-500">{{ __('Learn about shopping on Somba Market.') }}</span></span>
                            </a>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-4">
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-slate-500">{{ __('Your marketplace') }}</p>
                            @auth
                                @if (auth()->user()->hasAnyRole(['super_admin', 'admin', 'delivery', 'support']))
                                    <a href="{{ route('dashboard') }}" class="mt-3 flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold text-slate-800 transition hover:bg-white hover:text-orange-700">{{ __('My account') }}<span class="ml-auto">→</span></a>
                                @elseif (auth()->user()->hasRole('customer'))
                                    <a href="{{ route('customer.dashboard') }}" class="mt-3 flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold text-slate-800 transition hover:bg-white hover:text-orange-700">{{ __('My account') }}<span class="ml-auto">→</span></a>
                                    <a href="{{ route('customer.orders.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold text-slate-800 transition hover:bg-white hover:text-orange-700">{{ __('My orders') }}<span class="ml-auto">→</span></a>
                                    <a href="{{ route('customer.notifications.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold text-slate-800 transition hover:bg-white hover:text-orange-700">{{ __('Notifications') }} @if ($unreadNotificationCount)<span class="ml-auto rounded-full bg-orange-600 px-2 py-0.5 text-xs text-white">{{ $unreadNotificationCount }}</span>@endif</a>
                                    @if (auth()->user()->hasRole('vendor'))
                                        <a href="{{ route('vendor.dashboard') }}" class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold text-slate-800 transition hover:bg-white hover:text-orange-700">{{ __('Seller center') }}<span class="ml-auto">→</span></a>
                                    @else
                                        <a href="{{ route('customer.vendor-application.create') }}" class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold text-slate-800 transition hover:bg-white hover:text-orange-700">{{ __('Become a seller') }}<span class="ml-auto">→</span></a>
                                    @endif
                                    @if (Route::has('profile.show'))
                                        <a href="{{ route('profile.show') }}" class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold text-slate-800 transition hover:bg-white hover:text-orange-700">{{ __('Profile settings') }}<span class="ml-auto">→</span></a>
                                    @endif
                                @else
                                    <a href="{{ route('dashboard') }}" class="mt-3 flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold text-slate-800 transition hover:bg-white hover:text-orange-700">{{ __('My account') }}<span class="ml-auto">→</span></a>
                                @endif
                            @else
                                <button type="button" x-on:click="openAuth('login')" class="mt-3 flex w-full items-center gap-3 rounded-lg px-3 py-3 text-left text-sm font-semibold text-slate-800 transition hover:bg-white hover:text-orange-700">{{ __('Log In') }}<span class="ml-auto">→</span></button>
                                <button type="button" x-on:click="openAuth('register')" class="flex w-full items-center gap-3 rounded-lg px-3 py-3 text-left text-sm font-semibold text-slate-800 transition hover:bg-white hover:text-orange-700">{{ __('Create account') }}<span class="ml-auto">→</span></button>
                            @endauth
                        </div>
                    </div>
                </div>
            </div>

            <div class="relative flex items-stretch" x-on:mouseenter="openMenu = 'categories'">
                <button type="button" x-on:click="window.matchMedia('(hover: hover)').matches ? openMenu = 'categories' : toggleMenu('categories')" x-bind:aria-expanded="openMenu === 'categories'" class="inline-flex items-center gap-1 rounded-xl px-3 text-sm font-semibold text-slate-700 transition hover:bg-orange-50 hover:text-orange-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/40">
                    {{ __('Categories') }}
                    <svg class="h-4 w-4 transition-transform duration-200" x-bind:class="openMenu === 'categories' ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                </button>
                <div x-cloak x-show="openMenu === 'categories'" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="translate-y-1 opacity-0" x-transition:enter-end="translate-y-0 opacity-100" x-transition:leave="transition ease-in duration-100" x-transition:leave-start="translate-y-0 opacity-100" x-transition:leave-end="translate-y-1 opacity-0" class="absolute left-1/2 top-full z-50 w-[min(90vw,42rem)] -translate-x-1/2 pt-3">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl shadow-slate-950/15">
                        <div class="mb-3 flex items-center justify-between gap-4">
                            <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-orange-700">{{ __('Shop by category') }}</p><p class="mt-1 text-xs text-slate-500">{{ __('Choose a category to see matching products.') }}</p></div>
                            <a href="{{ route('home') }}#categories" class="shrink-0 text-xs font-bold text-orange-700 hover:text-orange-900">{{ __('See all') }} →</a>
                        </div>
                        <div class="grid grid-cols-2 gap-1 sm:grid-cols-3">
                            @forelse (array_slice($navigationCategories, 0, 12) as $category)
                                <a href="{{ route('home', ['category' => $category['slug']]) }}#boutique" class="rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-orange-50 hover:text-orange-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/40">
                                    <span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-md bg-orange-100 text-orange-700" aria-hidden="true">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 5h7v7H4zM13 5h7v7h-7zM4 14h7v7H4zM13 14h7v7h-7z"/></svg>
                                    </span>{{ $category['name'] }}
                                </a>
                            @empty
                                <p class="col-span-full rounded-lg bg-slate-50 px-3 py-4 text-sm text-slate-600">{{ __('Categories will appear here as local stores add products.') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <a href="{{ route('home') }}#fonctionnement" class="inline-flex items-center rounded-xl px-3 text-sm font-semibold text-slate-700 transition hover:bg-orange-50 hover:text-orange-700">{{ __('How it works') }}</a>
            <a href="{{ route('services.index') }}" class="inline-flex items-center rounded-xl px-3 text-sm font-semibold text-slate-700 transition hover:bg-orange-50 hover:text-orange-700">{{ __('Services') }}</a>
        </div>

        <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
            @guest
                <button type="button" x-on:click="openAuth('login')" class="hidden rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 hover:text-orange-700 lg:inline-flex">{{ __('Log In') }}</button>
                <button type="button" x-on:click="openAuth('register')" class="hidden rounded-xl bg-orange-500 px-3.5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-600 lg:inline-flex">{{ __('Create account') }}</button>
            @endguest

            @auth
                <div class="relative hidden lg:block" x-data="{ accountOpen: false }" x-on:mouseenter="accountOpen = true" x-on:mouseleave="accountOpen = false" x-on:focusin="accountOpen = true" x-on:focusout="if (!$el.contains($event.relatedTarget)) accountOpen = false" x-on:keydown.escape.stop="accountOpen = false">
                    <button type="button" x-on:click="accountOpen = !accountOpen" x-bind:aria-expanded="accountOpen" class="inline-flex max-w-40 items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-orange-50 hover:text-orange-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/40">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-orange-100 text-sm font-extrabold text-orange-800">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                        <span class="max-w-20 truncate">{{ auth()->user()->name }}</span>
                        <svg class="h-4 w-4" x-bind:class="accountOpen ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div x-cloak x-show="accountOpen" x-transition class="absolute right-0 top-full z-50 w-56 pt-2">
                        <div class="rounded-xl border border-slate-200 bg-white p-2 shadow-xl">
                            @if (auth()->user()->hasAnyRole(['super_admin', 'admin', 'delivery', 'support']))
                                <a href="{{ route('dashboard') }}" class="block rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-orange-50 hover:text-orange-700">{{ __('My account') }}</a>
                            @elseif (auth()->user()->hasRole('customer'))
                                <a href="{{ route('customer.dashboard') }}" class="block rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-orange-50 hover:text-orange-700">{{ __('My account') }}</a>
                                <a href="{{ route('customer.orders.index') }}" class="block rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-orange-50 hover:text-orange-700">{{ __('My orders') }}</a>
                                <a href="{{ route('customer.notifications.index') }}" class="flex items-center justify-between rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-orange-50 hover:text-orange-700">{{ __('Notifications') }} @if ($unreadNotificationCount)<span class="rounded-full bg-orange-600 px-2 py-0.5 text-xs text-white">{{ $unreadNotificationCount }}</span>@endif</a>
                                @if (auth()->user()->hasRole('vendor'))
                                    <a href="{{ route('vendor.dashboard') }}" class="block rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-orange-50 hover:text-orange-700">{{ __('Seller center') }}</a>
                                @else
                                    <a href="{{ route('customer.vendor-application.create') }}" class="block rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-orange-50 hover:text-orange-700">{{ __('Become a seller') }}</a>
                                @endif
                                @if (Route::has('profile.show'))
                                    <a href="{{ route('profile.show') }}" class="block rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-orange-50 hover:text-orange-700">{{ __('Profile settings') }}</a>
                                @endif
                            @else
                                <a href="{{ route('dashboard') }}" class="block rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-orange-50 hover:text-orange-700">{{ __('My account') }}</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100 pt-2" data-confirmation data-confirm-title="{{ __('Confirm log out') }}" data-confirm-message="{{ __('Are you sure you want to log out?') }}" data-confirm-item="{{ auth()->user()->name }}" data-confirm-label="{{ __('Log Out') }}" data-confirm-variant="neutral">
                                @csrf
                                <button type="submit" class="w-full rounded-lg px-3 py-2.5 text-left text-sm font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-950">{{ __('Log Out') }}</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endauth

            <div class="relative flex items-center" x-on:mouseenter="cartOpen = true" x-on:mouseleave="cartOpen = false" x-on:focusin="cartOpen = true" x-on:focusout="if (!$el.contains($event.relatedTarget)) cartOpen = false">
                <a href="{{ route('cart.index') }}" aria-label="{{ __('Cart') }} ({{ $cartCount }})" class="relative flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-800 transition duration-200 hover:bg-orange-100 hover:text-orange-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/50">
                    <svg class="h-5 w-5 transition-transform duration-200 group-hover:-rotate-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.4 12.2a2 2 0 002 1.6h8.8a2 2 0 002-1.6L22 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                    <span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-orange-600 px-1 text-[10px] font-extrabold text-white">{{ $cartCount }}</span>
                </a>
                <button type="button" x-on:click="cartOpen = !cartOpen" x-bind:aria-expanded="cartOpen" aria-controls="cart-preview" aria-label="{{ __('Open cart preview') }}" class="ml-0.5 flex h-8 w-5 items-center justify-center rounded-md text-slate-500 transition hover:bg-orange-50 hover:text-orange-700 lg:hidden">
                    <svg class="h-4 w-4 transition-transform duration-200" x-bind:class="cartOpen ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                </button>
                <div id="cart-preview" x-cloak x-show="cartOpen" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="translate-y-1 opacity-0" x-transition:enter-end="translate-y-0 opacity-100" x-transition:leave="transition ease-in duration-100" x-transition:leave-start="translate-y-0 opacity-100" x-transition:leave-end="translate-y-1 opacity-0" class="absolute right-0 top-full z-50 w-80 max-w-[90vw] pt-2">
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 text-slate-950 shadow-2xl shadow-slate-950/15">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h2 class="font-extrabold">{{ __('Your cart') }}</h2>
                            <span class="rounded-full bg-orange-100 px-2.5 py-1 text-xs font-bold text-orange-800">{{ $cartCount }}</span>
                        </div>
                        @if ($navigationCartItems->isEmpty())
                            <p class="py-5 text-sm text-slate-600">{{ __('Your cart is empty.') }}</p>
                        @else
                            <ul class="max-h-72 divide-y divide-slate-100 overflow-y-auto">
                                @foreach ($navigationCartItems->take(4) as $item)
                                    @php($product = $item['product'])
                                    <li class="flex items-center gap-3 py-3">
                                        @if ($product?->image_url)
                                            <img src="{{ $product->image_url }}" alt="" class="h-12 w-12 shrink-0 rounded-lg bg-slate-100 object-cover">
                                        @else
                                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-orange-50 text-orange-700" aria-hidden="true">S</span>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-bold">{{ $product?->name ?? __('Product no longer available') }}</p>
                                            <p class="mt-0.5 text-xs text-slate-500">{{ $item['quantity'] }} × {{ $product ? number_format((float) $product->price, 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') . ' ' . $product->currency : __('Product no longer available') }}</p>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        <a href="{{ route('cart.index') }}" class="group mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-slate-950 px-4 py-2.5 text-sm font-bold text-white transition duration-200 hover:bg-orange-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/50">
                            {{ __('View cart') }}
                            <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                        </a>
                    </div>
                </div>
            </div>

            @auth
                @if ($authUser->hasAnyRole(['customer', 'vendor']))
                    <div class="hidden items-center gap-1 lg:flex">
                        <a href="{{ route($messagesRoute) }}" aria-label="{{ __('Messages') }}" title="{{ __('Messages') }}" class="relative flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700 transition hover:bg-orange-100 hover:text-orange-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/50">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.4 8.4 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.4 8.4 0 01-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 01-.9-3.8A8.5 8.5 0 018.7 3.9a8.4 8.4 0 013.8-.9h.5a8.5 8.5 0 018 8v.5Z"/></svg>
                            @if ($unreadNotificationCount > 0)
                                <span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-orange-600 px-1 text-[10px] font-extrabold text-white">{{ $unreadNotificationCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route($notificationsRoute) }}" aria-label="{{ __('Notifications') }}" title="{{ __('Notifications') }}" class="relative flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700 transition hover:bg-orange-100 hover:text-orange-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/50">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                            @if ($unreadNotificationCount > 0)
                                <span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-orange-600 px-1 text-[10px] font-extrabold text-white">{{ $unreadNotificationCount }}</span>
                            @endif
                        </a>
                    </div>
                @endif
            @endauth

            <button type="button" x-on:click="toggleTheme()" x-bind:aria-label="dark ? @js(__('Switch to light theme')) : @js(__('Switch to dark theme'))" x-bind:title="dark ? @js(__('Switch to light theme')) : @js(__('Switch to dark theme'))" class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700 transition hover:bg-orange-100 hover:text-orange-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/50">
                <svg x-show="!dark" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
                <svg x-show="dark" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.9 13A8.5 8.5 0 0111 3.1 8.7 8.7 0 1020.9 13Z"/></svg>
            </button>

            <div class="hidden items-center gap-0.5 rounded-xl bg-slate-100 p-1 text-xs font-bold lg:flex">
                <a href="{{ route('locale.switch', 'fr') }}" aria-label="{{ __('French') }}" class="rounded-lg px-2 py-1.5 transition {{ app()->getLocale() === 'fr' ? 'bg-white text-orange-700 shadow-sm' : 'text-slate-500 hover:text-orange-700' }}">FR</a>
                <a href="{{ route('locale.switch', 'en') }}" aria-label="{{ __('English') }}" class="rounded-lg px-2 py-1.5 transition {{ app()->getLocale() === 'en' ? 'bg-white text-orange-700 shadow-sm' : 'text-slate-500 hover:text-orange-700' }}">EN</a>
            </div>

            <button type="button" x-on:click="mobileOpen = !mobileOpen" x-bind:aria-expanded="mobileOpen" aria-label="{{ __('Toggle navigation menu') }}" class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-800 transition hover:bg-orange-100 hover:text-orange-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/50 lg:hidden">
                <svg x-show="!mobileOpen" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                <svg x-show="mobileOpen" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>
    </nav>

    <div x-cloak x-show="mobileOpen" x-transition class="absolute inset-x-0 top-full z-50 border-t border-slate-200 bg-white shadow-xl lg:hidden">
        <div class="mx-auto max-w-7xl px-4 py-4 sm:px-6">
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('home') }}#accueil" class="rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-700">{{ __('Home') }}</a>
                <a href="{{ route('home') }}#boutique" class="rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-700">{{ __('All products') }}</a>
                <a href="{{ route('home') }}#categories" class="rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-700">{{ __('Categories') }}</a>
                <a href="{{ route('home') }}#boutiques" class="rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-700">{{ __('Local stores') }}</a>
                <a href="{{ route('home') }}#favoris" class="rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-700">{{ __('Your favorites') }}</a>
                <a href="{{ route('home') }}#fonctionnement" class="rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-700">{{ __('How it works') }}</a>
                <a href="{{ route('services.index') }}" class="rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-700">{{ __('Services') }}</a>
            </div>
            @if ($navigationCategories !== [])
                <div class="mt-4 border-t border-slate-100 pt-3">
                    <p class="mb-2 text-xs font-bold uppercase tracking-wider text-orange-700">{{ __('Shop by category') }}</p>
                    <div class="grid grid-cols-2 gap-1">
                        @foreach (array_slice($navigationCategories, 0, 8) as $category)
                            <a href="{{ route('home', ['category' => $category['slug']]) }}#boutique" class="truncate rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-orange-50 hover:text-orange-700">{{ $category['name'] }}</a>
                        @endforeach
                    </div>
                </div>
            @endif
            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                @guest
                    <button type="button" x-on:click="openAuth('login')" class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-800">{{ __('Log In') }}</button>
                    <button type="button" x-on:click="openAuth('register')" class="rounded-lg bg-orange-500 px-3 py-2 text-sm font-bold text-white">{{ __('Create account') }}</button>
                @endguest
                @auth
                    @if ($authUser->hasAnyRole(['customer', 'vendor']))
                        <div class="grid w-full grid-cols-2 gap-2 border-b border-slate-100 pb-3">
                            <a href="{{ route($messagesRoute) }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-orange-50 px-3 py-2.5 text-sm font-bold text-orange-800">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.4 8.4 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.4 8.4 0 01-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 01-.9-3.8A8.5 8.5 0 018.7 3.9a8.4 8.4 0 013.8-.9h.5a8.5 8.5 0 018 8v.5Z"/></svg>
                                {{ __('Messages') }}
                                @if ($unreadNotificationCount > 0)<span class="rounded-full bg-orange-600 px-1.5 py-0.5 text-[10px] text-white">{{ $unreadNotificationCount }}</span>@endif
                            </a>
                            <a href="{{ route($notificationsRoute) }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-slate-100 px-3 py-2.5 text-sm font-bold text-slate-800">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                                {{ __('Notifications') }}
                                @if ($unreadNotificationCount > 0)<span class="rounded-full bg-orange-600 px-1.5 py-0.5 text-[10px] text-white">{{ $unreadNotificationCount }}</span>@endif
                            </a>
                        </div>
                    @endif
                    @if (auth()->user()->hasAnyRole(['super_admin', 'admin', 'delivery', 'support']))
                        <a href="{{ route('dashboard') }}" class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-800">{{ __('My account') }}</a>
                    @elseif (auth()->user()->hasRole('customer'))
                        <a href="{{ route('customer.dashboard') }}" class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-800">{{ __('My account') }}</a>
                        <a href="{{ route('customer.orders.index') }}" class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-800">{{ __('My orders') }}</a>
                        @if (auth()->user()->hasRole('vendor'))
                            <a href="{{ route('vendor.dashboard') }}" class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-800">{{ __('Seller center') }}</a>
                        @else
                            <a href="{{ route('customer.vendor-application.create') }}" class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-800">{{ __('Become a seller') }}</a>
                        @endif
                        @if (Route::has('profile.show'))
                            <a href="{{ route('profile.show') }}" class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-800">{{ __('Profile settings') }}</a>
                        @endif
                    @else
                        <a href="{{ route('dashboard') }}" class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-800">{{ __('My account') }}</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" data-confirmation data-confirm-title="{{ __('Confirm log out') }}" data-confirm-message="{{ __('Are you sure you want to log out?') }}" data-confirm-item="{{ auth()->user()->name }}" data-confirm-label="{{ __('Log Out') }}" data-confirm-variant="neutral">
                        @csrf
                        <button type="submit" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">{{ __('Log Out') }}</button>
                    </form>
                @endauth
                <div class="ml-auto flex items-center gap-1 rounded-lg bg-slate-100 p-1 text-xs font-bold">
                    <a href="{{ route('locale.switch', 'fr') }}" class="rounded-md px-2 py-1.5 {{ app()->getLocale() === 'fr' ? 'bg-white text-orange-700 shadow-sm' : 'text-slate-500' }}">FR</a>
                    <a href="{{ route('locale.switch', 'en') }}" class="rounded-md px-2 py-1.5 {{ app()->getLocale() === 'en' ? 'bg-white text-orange-700 shadow-sm' : 'text-slate-500' }}">EN</a>
                </div>
            </div>
        </div>
    </div>

    </header>

    @guest
        <div x-cloak x-show="authModalOpen" x-transition.opacity class="fixed inset-0 z-[70] flex items-center justify-center overflow-y-auto bg-slate-950/65 p-4 backdrop-blur-sm" role="presentation" x-on:click.self="closeAuth()">
            <section role="dialog" aria-modal="true" aria-labelledby="public-auth-title" class="my-auto max-h-[calc(100dvh-2rem)] w-full max-w-md overflow-y-auto overscroll-contain rounded-3xl border border-white/20 bg-white shadow-2xl md:max-w-4xl">
                <div class="grid md:grid-cols-2">
                    <aside class="relative hidden min-h-[34rem] flex-col justify-end overflow-hidden bg-slate-950 p-8 text-white md:flex">
                        <img src="https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=1000&q=85" alt="{{ __('Fresh products at a local market') }}" class="absolute inset-0 h-full w-full object-cover opacity-65">
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/30 to-slate-950/10"></div>
                        <div class="relative">
                            <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-orange-500 text-xl font-black text-white shadow-lg shadow-orange-950/30">S</span>
                            <p class="mt-6 text-xs font-bold uppercase tracking-[0.2em] text-orange-300">{{ __('Your local marketplace') }}</p>
                            <h3 class="mt-2 text-3xl font-extrabold leading-tight">{{ __('Good finds start close to home.') }}</h3>
                            <p class="mt-3 max-w-sm text-sm leading-6 text-slate-200">{{ __('Sign in to follow your orders, save favorites, and discover trusted local stores.') }}</p>
                            <div class="mt-6 flex flex-wrap gap-2 text-xs font-semibold">
                                <span class="rounded-full border border-white/20 bg-white/10 px-3 py-1.5">{{ __('Local stores') }}</span>
                                <span class="rounded-full border border-white/20 bg-white/10 px-3 py-1.5">{{ __('Secure checkout') }}</span>
                            </div>
                        </div>
                    </aside>
                    <div class="mx-auto w-full max-w-md">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-orange-700">{{ config('app.name', 'Somba Market') }}</p>
                        <h2 id="public-auth-title" class="mt-1 text-2xl font-extrabold text-slate-950" x-text="authMode === 'login' ? @js(__('Welcome back')) : @js(__('Create your customer account'))"></h2>
                        <p class="mt-1 text-sm text-slate-500">{{ __('Sign in or create an account without leaving the marketplace.') }}</p>
                    </div>
                    <button type="button" x-on:click="closeAuth()" aria-label="{{ __('Close') }}" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 transition hover:bg-orange-100 hover:text-orange-700">×</button>
                </div>

                <div class="grid grid-cols-2 gap-2 px-6 pt-5">
                    <button type="button" x-on:click="openAuth('login')" x-bind:class="authMode === 'login' ? 'bg-slate-950 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" class="rounded-xl px-4 py-2.5 text-sm font-bold transition">{{ __('Log In') }}</button>
                    <button type="button" x-on:click="openAuth('register')" x-bind:class="authMode === 'register' ? 'bg-orange-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" class="rounded-xl px-4 py-2.5 text-sm font-bold transition">{{ __('Create account') }}</button>
                </div>

                <div class="px-6 pb-6 pt-4">
                    <div x-show="authMode === 'login'">
                        <x-validation-errors class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700" />
                        @session('status')
                            <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">{{ $value }}</div>
                        @endsession
                        <form method="POST" action="{{ route('login') }}" class="space-y-4">
                            @csrf
                            <x-social-auth-options />
                            <label class="block text-sm font-semibold text-slate-700" for="public-login-email">{{ __('Email') }}
                                <input id="public-login-email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" autofocus class="sombra-input mt-2">
                            </label>
                            <label class="block text-sm font-semibold text-slate-700" for="public-login-password">{{ __('Password') }}
                                <input id="public-login-password" name="password" type="password" required autocomplete="current-password" class="sombra-input mt-2">
                            </label>
                            <label class="flex items-center gap-2 text-sm text-slate-600">
                                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                                {{ __('Remember me') }}
                            </label>
                            <button type="submit" class="sombra-btn-primary w-full justify-center rounded-xl py-3">{{ __('Log in') }}</button>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="block text-center text-sm font-semibold text-orange-700 hover:text-orange-900">{{ __('Forgot your password?') }}</a>
                            @endif
                        </form>
                    </div>

                    <div x-show="authMode === 'register'">
                        <x-validation-errors class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700" />
                        <form method="POST" action="{{ route('register') }}" class="space-y-4">
                            @csrf
                            <x-social-auth-options />
                            <label class="block text-sm font-semibold text-slate-700" for="public-register-name">{{ __('Name') }}
                                <input id="public-register-name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name" class="sombra-input mt-2">
                            </label>
                            <label class="block text-sm font-semibold text-slate-700" for="public-register-email">{{ __('Email') }}
                                <input id="public-register-email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="sombra-input mt-2">
                            </label>
                            <label class="block text-sm font-semibold text-slate-700" for="public-register-password">{{ __('Password') }}
                                <input id="public-register-password" name="password" type="password" required autocomplete="new-password" class="sombra-input mt-2">
                            </label>
                            <label class="block text-sm font-semibold text-slate-700" for="public-register-password-confirmation">{{ __('Confirm Password') }}
                                <input id="public-register-password-confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="sombra-input mt-2">
                            </label>
                            <button type="submit" class="sombra-btn-primary w-full justify-center rounded-xl py-3">{{ __('Create account') }}</button>
                        </form>
                        <p class="mt-4 text-center text-xs leading-5 text-slate-500">{{ __('Want to sell? Create a customer account first, then submit a seller application from your account.') }}</p>
                    </div>
                </div>
                    </div>
                </div>
            </section>
        </div>
    @endguest
    <x-action-confirmation />
</div>
