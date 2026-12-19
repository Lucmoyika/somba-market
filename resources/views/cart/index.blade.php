<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f97316">
        @include('components.pwa-head')
        <title>{{ __('Your cart') }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="public-market min-h-screen bg-slate-50 text-slate-900 antialiased">
        @include('components.public-navigation')

        <main class="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <x-public-breadcrumbs :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('Your cart')],
            ]" />
            <div class="mb-8">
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
                @guest
                    <div role="status" class="mb-5 flex flex-col gap-3 rounded-xl border border-orange-200 bg-orange-50 p-4 text-sm text-orange-900 sm:flex-row sm:items-center sm:justify-between">
                        <p>{{ __('Sign in to place your order. Your cart will be kept.') }}</p>
                        <a href="{{ route('customer.checkout.create') }}" class="shrink-0 font-bold text-orange-800 underline decoration-orange-400 underline-offset-4 hover:text-orange-950">{{ __('Log in to continue') }}</a>
                    </div>
                @endguest
                @if (! $canCheckout)
                    <div role="status" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        {{ __('Some items are unavailable or have changed. Update or remove them before checkout. Products from the same store must use the same currency.') }}
                    </div>
                @endif

                <div class="space-y-5">
                    @foreach ($groups as $group)
                        @php
                            $storeName = $group->first()['product']?->store?->name ?? __('Unavailable products');
                            $cartUiItems = $group
                                ->filter(fn (array $item) => $item['purchasable'] && $item['product'] !== null && $item['product']->stock > 0)
                                ->map(fn (array $item) => [
                                    'id' => $item['product_id'],
                                    'price' => (string) $item['product']->price,
                                    'currency' => $item['product']->currency,
                                    'quantity' => min($item['quantity'], $item['product']->stock),
                                    'stock' => $item['product']->stock,
                                ])
                                ->values()
                                ->all();
                            $currencyGroups = collect($cartUiItems)->groupBy('currency');
                        @endphp
                        <section x-data="cartGroup(@js($cartUiItems))" class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Order from') }}</p>
                                    <h2 class="mt-1 text-lg font-bold text-slate-900">{{ $storeName }}</h2>
                                </div>
                                @foreach ($currencyGroups as $currency => $currencyItems)
                                    @php
                                        $subtotalParts = $currencyItems
                                            ->map(fn (array $item) => \App\Support\Money::multiply($item['price'], $item['quantity']));
                                        $subtotal = $subtotalParts->contains(null)
                                            ? null
                                            : \App\Support\Money::sum($subtotalParts->all());
                                    @endphp
                                    <p class="text-right text-sm font-semibold text-slate-700">
                                        {{ __('Subtotal') }}:
                                        <span x-text="subtotal(@js($currency))" class="font-extrabold text-slate-950">{{ $subtotal === null ? '—' : number_format((float) $subtotal, 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') . ' ' . $currency }}</span>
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
                                                    @if ($item['purchasable'])
                                                        @php($lineTotal = \App\Support\Money::multiply($product->price, min($item['quantity'], $product->stock)))
                                                        <p class="mt-1 text-sm font-semibold text-slate-700">{{ __('Line total') }}: <span x-text="lineTotal({{ $item['product_id'] }})">{{ $lineTotal === null ? '—' : number_format((float) $lineTotal, 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') . ' ' . $product->currency }}</span></p>
                                                    @endif
                                                @endif
                                                @unless ($item['available'])
                                                    <p class="mt-1 text-sm font-medium text-rose-700">{{ __('This product is no longer available in the requested quantity.') }}</p>
                                                @endunless
                                            </div>
                                        </div>

                                        <div class="flex items-center justify-between gap-4 sm:justify-end">
                                            @if ($item['purchasable'] && $product && $product->stock > 0)
                                                <form method="POST" action="{{ route('cart.items.update', $product) }}" class="flex flex-wrap items-center gap-2">
                                                    @csrf
                                                    @method('PATCH')
                                                    <label class="sr-only" for="quantity-{{ $product->id }}">{{ __('Quantity') }}</label>
                                                    <div role="group" aria-label="{{ __('Quantity') }}" class="inline-flex items-center rounded-xl border border-slate-200 bg-slate-50 p-1">
                                                        <button type="button" x-on:click="saveQuantity({{ $product->id }}, quantities[{{ $product->id }}] - 1, $event.currentTarget.form, $nextTick)" x-bind:disabled="quantities[{{ $product->id }}] <= 1" aria-label="{{ __('Decrease quantity') }}" class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-700 transition hover:bg-white hover:text-orange-700 disabled:cursor-not-allowed disabled:opacity-40">
                                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14"/></svg>
                                                        </button>
                                                        <input id="quantity-{{ $product->id }}" type="number" name="quantity" x-model.number="quantities[{{ $product->id }}]" x-on:change="setQuantity({{ $product->id }}, $event.target.value)" value="{{ min($item['quantity'], $product->stock) }}" min="1" max="{{ $product->stock }}" required class="w-14 border-0 bg-transparent p-0 text-center text-sm font-bold text-slate-900 focus:ring-0">
                                                        <button type="button" x-on:click="saveQuantity({{ $product->id }}, quantities[{{ $product->id }}] + 1, $event.currentTarget.form, $nextTick)" x-bind:disabled="quantities[{{ $product->id }}] >= {{ $product->stock }}" aria-label="{{ __('Increase quantity') }}" class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-700 transition hover:bg-white hover:text-orange-700 disabled:cursor-not-allowed disabled:opacity-40">
                                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14m-7-7h14"/></svg>
                                                        </button>
                                                    </div>
                                                    <button type="submit" class="rounded-lg bg-orange-50 px-3 py-2 text-sm font-bold text-orange-700 transition hover:bg-orange-600 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/40">{{ __('Update') }}</button>
                                                    <span class="basis-full text-xs text-slate-500">{{ __('Use + or - to save quantity automatically.') }}</span>
                                                </form>
                                            @else
                                                <span class="text-sm text-slate-500">{{ __('Quantity: :quantity', ['quantity' => $item['quantity']]) }}</span>
                                            @endif

                                            <form
                                                method="POST"
                                                action="{{ route('cart.items.destroy', $item['product_id']) }}"
                                                data-confirmation
                                                data-confirm-title="{{ __('Remove') }}"
                                                data-confirm-message="{{ __('Remove this item from your cart?') }}"
                                                data-confirm-item="{{ $product?->name ?? __('Product no longer available') }}"
                                                data-confirm-label="{{ __('Remove') }}"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg bg-rose-50 px-3 py-2 text-sm font-bold text-rose-700 transition hover:bg-rose-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500/40">{{ __('Remove') }}</button>
                                            </form>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>

                <div class="mt-7 flex flex-col-reverse items-stretch justify-between gap-3 sm:flex-row sm:items-center">
                    <a href="{{ route('home') }}#boutique" class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-center text-sm font-semibold text-slate-700 hover:border-orange-200 hover:text-orange-700">{{ __('Continue shopping') }}</a>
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
