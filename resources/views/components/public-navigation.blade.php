@php($cartCount = array_sum(array_map('intval', session('cart', []))))
<header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/95 shadow-sm shadow-slate-900/5 backdrop-blur">
    <nav class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-4 gap-y-3 px-4 py-3 sm:px-6 lg:min-h-[76px] lg:flex-nowrap lg:gap-0 lg:py-0 lg:px-8" aria-label="{{ __('Main navigation') }}">
        <a href="{{ route('home') }}#accueil" class="flex shrink-0 items-center gap-3" aria-label="{{ __('Somba Market home') }}">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-orange-600 text-lg font-extrabold text-white shadow-lg shadow-orange-600/20">S</span>
            <span>
                <span class="block text-lg font-extrabold tracking-tight text-slate-950">{{ config('app.name', 'Somba Market') }}</span>
                <span class="hidden text-xs text-slate-500 sm:block">{{ __('The market close to you.') }}</span>
            </span>
        </a>

        <div class="order-3 -mx-4 flex w-[calc(100%+2rem)] items-stretch gap-1 overflow-x-auto border-t border-slate-100 px-4 pt-2 text-sm font-semibold text-slate-600 sm:order-none sm:mx-0 sm:w-auto sm:border-0 sm:px-0 sm:pt-0 lg:h-[76px]">
            <a href="{{ route('home') }}#accueil" class="shrink-0 rounded-xl px-3 py-2.5 transition hover:bg-orange-50 hover:text-orange-700 focus-visible:bg-orange-50 focus-visible:text-orange-700 focus-visible:outline-none lg:flex lg:items-center lg:rounded-none lg:px-4 lg:py-0">{{ __('Home') }}</a>
            <a href="{{ route('home') }}#boutique" class="shrink-0 rounded-xl px-3 py-2.5 transition hover:bg-orange-50 hover:text-orange-700 focus-visible:bg-orange-50 focus-visible:text-orange-700 focus-visible:outline-none lg:flex lg:items-center lg:rounded-none lg:px-4 lg:py-0">{{ __('Shop') }}</a>
            <a href="{{ route('home') }}#categories" class="shrink-0 rounded-xl px-3 py-2.5 transition hover:bg-orange-50 hover:text-orange-700 focus-visible:bg-orange-50 focus-visible:text-orange-700 focus-visible:outline-none lg:flex lg:items-center lg:rounded-none lg:px-4 lg:py-0">{{ __('Categories') }}</a>
            <a href="{{ route('home') }}#fonctionnement" class="shrink-0 rounded-xl px-3 py-2.5 transition hover:bg-orange-50 hover:text-orange-700 focus-visible:bg-orange-50 focus-visible:text-orange-700 focus-visible:outline-none lg:flex lg:items-center lg:rounded-none lg:px-4 lg:py-0">{{ __('How it works') }}</a>
            @auth
                @if (auth()->user()->hasRole('customer'))
                    <a href="{{ route('customer.orders.index') }}" class="shrink-0 rounded-xl px-3 py-2.5 transition hover:bg-orange-50 hover:text-orange-700 focus-visible:bg-orange-50 focus-visible:text-orange-700 focus-visible:outline-none lg:flex lg:items-center lg:rounded-none lg:px-4 lg:py-0">{{ __('My orders') }}</a>
                @endif
            @endauth
        </div>

        <div class="flex shrink-0 items-center gap-2 sm:gap-3">
            @if (Route::has('login'))
                <a href="{{ route('login') }}" class="hidden rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 hover:text-orange-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/40 md:inline-flex">{{ __('Log In') }}</a>
            @endif
            @if (Route::has('register'))
                <a href="{{ route('register') }}" class="hidden rounded-xl bg-slate-100 px-3 py-2.5 text-sm font-bold text-slate-800 transition hover:bg-orange-50 hover:text-orange-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/40 lg:inline-flex">{{ __('Create account') }}</a>
            @endif
            <div
                class="relative"
                x-data="{ cartOpen: false }"
                x-on:mouseenter="cartOpen = true"
                x-on:mouseleave="cartOpen = false"
                x-on:focusin="cartOpen = true"
                x-on:focusout="if (!$el.contains($event.relatedTarget)) cartOpen = false"
                x-on:keydown.escape.window="cartOpen = false"
            >
                <div class="flex">
                    <a href="{{ route('cart.index') }}" class="group inline-flex items-center gap-2 rounded-l-xl bg-orange-500 px-3 py-2.5 text-sm font-bold text-white shadow-sm transition duration-200 hover:bg-orange-600 focus-visible:z-10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/60 focus-visible:ring-offset-2" aria-label="{{ __('Cart') }} ({{ $cartCount }})">
                        <svg class="h-4 w-4 transition-transform duration-200 group-hover:-rotate-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.4 12.2a2 2 0 002 1.6h8.8a2 2 0 002-1.6L22 8H6" />
                            <circle cx="10" cy="20" r="1" />
                            <circle cx="18" cy="20" r="1" />
                        </svg>
                        {{ __('Cart') }}
                        <span class="flex h-6 min-w-6 items-center justify-center rounded-full bg-slate-950 px-1.5 text-xs font-extrabold text-white">{{ $cartCount }}</span>
                    </a>
                    <button type="button" x-on:click="cartOpen = !cartOpen" x-bind:aria-expanded="cartOpen" aria-controls="cart-preview" aria-label="{{ __('Open cart preview') }}" class="rounded-r-xl border-l border-white/25 bg-orange-500 px-2 text-white transition duration-200 hover:bg-orange-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/60 focus-visible:ring-offset-2">
                        <svg class="h-4 w-4 transition-transform duration-200" x-bind:class="cartOpen ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                    </button>
                </div>
                <div id="cart-preview" x-cloak x-show="cartOpen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-2 opacity-0" x-transition:enter-end="translate-y-0 opacity-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-y-0 opacity-100" x-transition:leave-end="translate-y-2 opacity-0" class="absolute right-0 top-full z-50 w-80 max-w-[90vw] pt-2">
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
                                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-orange-50 text-orange-700" aria-hidden="true">
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 3h2l2.4 12.2a2 2 0 002 1.6h8.8a2 2 0 002-1.6L22 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                                            </span>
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
            <div class="flex items-center gap-0.5 rounded-xl bg-slate-100 p-1 text-xs font-bold">
                <a href="{{ route('locale.switch', 'fr') }}" aria-label="{{ __('French') }}" class="rounded-lg px-2 py-1.5 transition {{ app()->getLocale() === 'fr' ? 'bg-white text-orange-700 shadow-sm' : 'text-slate-500 hover:text-orange-700' }}">FR</a>
                <a href="{{ route('locale.switch', 'en') }}" aria-label="{{ __('English') }}" class="rounded-lg px-2 py-1.5 transition {{ app()->getLocale() === 'en' ? 'bg-white text-orange-700 shadow-sm' : 'text-slate-500 hover:text-orange-700' }}">EN</a>
            </div>
        </div>
    </nav>
</header>
