<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#4f46e5">
        <title>{{ __('Delivery details') }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
        <header class="border-b border-slate-100 bg-white">
            <nav class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8" aria-label="{{ __('Main navigation') }}">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 font-extrabold text-white">S</span>
                    <span class="font-extrabold text-slate-950">{{ config('app.name', 'Somba Market') }}</span>
                </a>
                <a href="{{ route('cart.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">{{ __('Back to cart') }}</a>
            </nav>
        </header>

        <main class="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <div class="mb-8">
                <h1 class="text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Delivery details') }}</h1>
                <p class="mt-2 text-slate-600">{{ __('A separate order will be created for each store in your cart.') }}</p>
            </div>

            @error('cart')
                <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-800">{{ $message }}</div>
            @enderror

            <div class="grid gap-6 lg:grid-cols-[1fr_0.85fr]">
                <form method="POST" action="{{ route('customer.checkout.store') }}" class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    @csrf
                    <h2 class="text-xl font-bold text-slate-950">{{ __('Where should we deliver?') }}</h2>
                    <div class="mt-5 space-y-4">
                        <div>
                            <label for="customer_name" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('Recipient name') }}</label>
                            <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name', auth()->user()->name) }}" autocomplete="name" required maxlength="255" class="sombra-input w-full rounded-xl">
                            @error('customer_name')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="customer_phone" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('Phone number') }}</label>
                            <input id="customer_phone" name="customer_phone" type="tel" value="{{ old('customer_phone') }}" autocomplete="tel" required maxlength="40" class="sombra-input w-full rounded-xl">
                            @error('customer_phone')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="delivery_address" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('Delivery address') }}</label>
                            <textarea id="delivery_address" name="delivery_address" rows="4" autocomplete="street-address" required maxlength="2000" class="sombra-input w-full rounded-xl">{{ old('delivery_address') }}</textarea>
                            @error('delivery_address')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <p class="mt-5 rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-sm leading-6 text-indigo-900">{{ __('No online payment is collected in this first checkout step. The seller will follow up about payment and delivery.') }}</p>
                    <button type="submit" class="sombra-btn-primary mt-6 w-full justify-center rounded-xl px-5 py-3">{{ __('Place orders') }}</button>
                </form>

                <aside class="h-fit rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <h2 class="text-xl font-bold text-slate-950">{{ __('Order summary') }}</h2>
                    <div class="mt-5 space-y-5">
                        @foreach ($groups as $group)
                            @php
                                $storeName = $group->first()['product']->store->name;
                                $currency = $group->first()['product']->currency;
                            @endphp
                            <section class="border-b border-slate-100 pb-4 last:border-0 last:pb-0">
                                <h3 class="font-semibold text-slate-800">{{ $storeName }}</h3>
                                <ul class="mt-2 space-y-2 text-sm text-slate-600">
                                    @foreach ($group as $item)
                                        <li class="flex justify-between gap-3">
                                            <span>{{ $item['quantity'] }} × {{ $item['product']->name }}</span>
                                            <span class="shrink-0">{{ number_format((float) $item['line_total'], 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} {{ $currency }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                <p class="mt-3 flex justify-between border-t border-slate-100 pt-3 text-sm font-bold text-slate-900">
                                    <span>{{ __('Subtotal') }}</span>
                                    <span>{{ number_format((float) \App\Support\Money::sum($group->pluck('line_total')->all()), 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} {{ $currency }}</span>
                                </p>
                            </section>
                        @endforeach
                    </div>
                </aside>
            </div>
        </main>
    </body>
</html>
