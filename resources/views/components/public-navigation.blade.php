@php($cartCount = array_sum(array_map('intval', session('cart', []))))
<header
    x-data="publicTheme"
    x-on:mouseleave="openMenu = null"
    x-on:keydown.escape.window="openMenu = null; mobileOpen = false"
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
                            <a href="{{ route('home') }}#fonctionnement" class="mt-1 flex items-start gap-3 rounded-xl p-3 transition hover:bg-orange-50">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg></span>
                                <span><span class="block text-sm font-bold text-slate-900">{{ __('How it works') }}</span><span class="mt-1 block text-xs text-slate-500">{{ __('Learn about shopping on Somba Market.') }}</span></span>
                            </a>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-4">
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-slate-500">{{ __('Your marketplace') }}</p>
                            @auth
                                <a href="{{ route('dashboard') }}" class="mt-3 flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold text-slate-800 transition hover:bg-white hover:text-orange-700">{{ __('My account') }}<span class="ml-auto">→</span></a>
                                @if (auth()->user()->hasRole('customer'))
                                    <a href="{{ route('customer.orders.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold text-slate-800 transition hover:bg-white hover:text-orange-700">{{ __('My orders') }}<span class="ml-auto">→</span></a>
                                @endif
                            @else
                                @if (Route::has('login'))
                                    <a href="{{ route('login') }}" class="mt-3 flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold text-slate-800 transition hover:bg-white hover:text-orange-700">{{ __('Log In') }}<span class="ml-auto">→</span></a>
                                @endif
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}" class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold text-slate-800 transition hover:bg-white hover:text-orange-700">{{ __('Create account') }}<span class="ml-auto">→</span></a>
                                @endif
                            @endauth
                            @guest
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="mt-2 inline-flex w-full items-center justify-center rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-orange-600">{{ __('Sell on Somba') }}</a>
                            @endif
                            @endguest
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
        </div>

        <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
            @guest
                @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="hidden rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 hover:text-orange-700 lg:inline-flex">{{ __('Log In') }}</a>
                @endif
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="hidden rounded-xl bg-orange-500 px-3.5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-orange-600 lg:inline-flex">{{ __('Create account') }}</a>
                @endif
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
                            <a href="{{ route('dashboard') }}" class="block rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-orange-50 hover:text-orange-700">{{ __('My account') }}</a>
                            @if (auth()->user()->hasRole('customer'))
                                <a href="{{ route('customer.orders.index') }}" class="block rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-orange-50 hover:text-orange-700">{{ __('My orders') }}</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100 pt-2">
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
                <a href="{{ route('home') }}#fonctionnement" class="rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-700">{{ __('How it works') }}</a>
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
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-800">{{ __('Log In') }}</a>
                    @endif
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="rounded-lg bg-orange-500 px-3 py-2 text-sm font-bold text-white">{{ __('Create account') }}</a>
                    @endif
                @endguest
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-800">{{ __('My account') }}</a>
                    @if (auth()->user()->hasRole('customer'))
                        <a href="{{ route('customer.orders.index') }}" class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-800">{{ __('My orders') }}</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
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
