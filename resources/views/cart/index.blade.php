<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#4f46e5">
        <title>{{ __('Your cart') }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
        <header class="border-b border-slate-100 bg-white">
            <nav class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8" aria-label="{{ __('Main navigation') }}">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 font-extrabold text-white">S</span>
                    <span class="font-extrabold text-slate-950">{{ config('app.name', 'Somba Market') }}</span>
                </a>
                <div class="flex items-center gap-3">
                    @auth
                        @if (auth()->user()->hasRole('customer'))
                            <a href="{{ route('customer.orders.index') }}" class="text-sm font-semibold text-slate-700 hover:text-indigo-700">{{ __('My orders') }}</a>
                        @endif
                    @endauth
                    <a href="{{ route('locale.switch', app()->getLocale() === 'fr' ? 'en' : 'fr') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600">{{ app()->getLocale() === 'fr' ? 'EN' : 'FR' }}</a>
                </div>
            </nav>
        </header>

        <main class="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <div class="mb-8">
                <a href="{{ route('home') }}#boutique" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">{{ __('Continue shopping') }}</a>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Your cart') }}</h1>
                <p class="mt-2 text-slate-600">{{ __('Review items from each store before placing your orders.') }}</p>
            </div>

            @if (session('success'))
                <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
            @endif
            @error('cart')
                <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-800">{{ $message }}</div>
            @enderror
            @error('quantity')
                <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-800">{{ $message }}</div>
            @enderror

            @if ($groups->isEmpty())
                <section class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                    <h2 class="text-xl font-bold text-slate-900">{{ __('Your cart is empty.') }}</h2>
                    <p class="mt-2 text-slate-600">{{ __('Explore the catalogue and add products from local stores.') }}</p>
                    <a href="{{ route('home') }}#boutique" class="sombra-btn-primary mt-6 inline-flex rounded-xl px-5 py-3">{{ __('Explore the shop') }}</a>
                </section>
            @else
                @if (! $canCheckout)
                    <div role="status" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        {{ __('Some items are unavailable or have changed. Update or remove them before checkout. Products from the same store must use the same currency.') }}
                    </div>
                @endif

                <div class="space-y-5">
                    @foreach ($groups as $group)
                        @php
                            $storeName = $group->first()['product']?->store?->name ?? __('Unavailable products');
                            $availableItems = $group->filter(fn (array $item) => $item['available'] && $item['product'] !== null);
                            $currencyGroups = $availableItems
                                ->filter(fn (array $item) => $item['line_total'] !== null)
                                ->groupBy(fn (array $item) => $item['product']->currency);
                        @endphp
                        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Order from') }}</p>
                                    <h2 class="mt-1 text-lg font-bold text-slate-900">{{ $storeName }}</h2>
                                </div>
                                @foreach ($currencyGroups as $currency => $currencyItems)
                                    <p class="text-right text-sm font-semibold text-slate-700">
                                        {{ __('Subtotal') }}:
                                        <span class="font-extrabold text-slate-950">{{ number_format((float) \App\Support\Money::sum($currencyItems->pluck('line_total')->all()), 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} {{ $currency }}</span>
                                    </p>
                                @endforeach
                            </div>

                            <div class="divide-y divide-slate-100">
                                @foreach ($group as $item)
                                    @php($product = $item['product'])
                                    <article class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:px-6">
                                        <div class="flex min-w-0 flex-1 items-center gap-4">
                                            @if ($product?->image_url)
                                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="h-20 w-20 shrink-0 rounded-xl object-cover">
                                            @else
                                                <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-xs text-slate-500">{{ __('No image') }}</div>
                                            @endif
                                            <div class="min-w-0">
                                                <h3 class="truncate font-bold text-slate-900">{{ $product?->name ?? __('Product no longer available') }}</h3>
                                                @if ($product)
                                                    <p class="mt-1 text-sm text-slate-500">{{ number_format((float) $product->price, 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} {{ $product->currency }}</p>
                                                @endif
                                                @unless ($item['available'])
                                                    <p class="mt-1 text-sm font-medium text-rose-700">{{ __('This product is no longer available in the requested quantity.') }}</p>
                                                @endunless
                                            </div>
                                        </div>

                                        <div class="flex items-center justify-between gap-4 sm:justify-end">
                                            @if ($item['purchasable'] && $product && $product->stock > 0)
                                                <form method="POST" action="{{ route('cart.items.update', $product) }}" class="flex items-center gap-2">
                                                    @csrf
                                                    @method('PATCH')
                                                    <label class="sr-only" for="quantity-{{ $product->id }}">{{ __('Quantity') }}</label>
                                                    <input id="quantity-{{ $product->id }}" type="number" name="quantity" value="{{ min($item['quantity'], $product->stock) }}" min="1" max="{{ $product->stock }}" required class="sombra-input w-20 rounded-lg">
                                                    <button type="submit" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-indigo-200 hover:text-indigo-700">{{ __('Update') }}</button>
                                                </form>
                                            @else
                                                <span class="text-sm text-slate-500">{{ __('Quantity: :quantity', ['quantity' => $item['quantity']]) }}</span>
                                            @endif

                                            <form method="POST" action="{{ route('cart.items.destroy', $item['product_id']) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-sm font-semibold text-rose-700 hover:text-rose-900">{{ __('Remove') }}</button>
                                            </form>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>

                <div class="mt-7 flex flex-col-reverse items-stretch justify-between gap-3 sm:flex-row sm:items-center">
                    <a href="{{ route('home') }}#boutique" class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-center text-sm font-semibold text-slate-700 hover:border-indigo-200 hover:text-indigo-700">{{ __('Continue shopping') }}</a>
                    @if ($canCheckout)
                        <a href="{{ route('customer.checkout.create') }}" class="sombra-btn-primary justify-center rounded-xl px-6 py-3">{{ __('Proceed to checkout') }}</a>
                    @else
                        <button type="button" disabled class="sombra-btn-primary cursor-not-allowed justify-center rounded-xl px-6 py-3 opacity-50">{{ __('Proceed to checkout') }}</button>
                    @endif
                </div>
            @endif
        </main>
    </body>
</html>
