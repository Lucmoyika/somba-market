<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="{{ __('Discover :name on Somba Market.', ['name' => $product->name]) }}">
        <meta name="theme-color" content="#4f46e5">
        <title>{{ $product->name }} — {{ config('app.name', 'Somba Market') }}</title>
        <link rel="preconnect" href="https://images.unsplash.com">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
        <header class="border-b border-slate-100 bg-white">
            <nav class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8" aria-label="{{ __('Main navigation') }}">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 font-extrabold text-white">S</span>
                    <span class="font-extrabold text-slate-950">{{ config('app.name', 'Somba Market') }}</span>
                </a>
                <div class="flex items-center gap-4">
                    <a href="{{ route('home') }}#boutique" class="text-sm font-semibold text-indigo-600 hover:text-indigo-700">{{ __('Back to the shop') }}</a>
                    <a href="{{ route('cart.index') }}" class="text-sm font-semibold text-slate-700 hover:text-indigo-700">{{ __('Cart') }} ({{ array_sum(array_map('intval', session('cart', []))) }})</a>
                    <div class="flex gap-1 rounded-xl border border-slate-200 px-2 py-2 text-xs font-bold">
                        <a href="{{ route('locale.switch', 'fr') }}" aria-label="{{ __('French') }}" class="{{ app()->getLocale() === 'fr' ? 'text-indigo-700' : 'text-slate-500' }}">FR</a>
                        <span class="text-slate-300">|</span>
                        <a href="{{ route('locale.switch', 'en') }}" aria-label="{{ __('English') }}" class="{{ app()->getLocale() === 'en' ? 'text-indigo-700' : 'text-slate-500' }}">EN</a>
                    </div>
                </div>
            </nav>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <div class="grid overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm md:grid-cols-2">
                <div class="min-h-72 bg-slate-100 md:min-h-[520px]">
                    @if ($product->image_url)
                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="h-full min-h-72 w-full object-cover md:min-h-[520px]">
                    @else
                        <div class="flex h-full min-h-72 items-center justify-center text-sm text-slate-500 md:min-h-[520px]">{{ __('Image unavailable') }}</div>
                    @endif
                </div>
                <div class="flex flex-col justify-center p-6 sm:p-10">
                    <p class="text-sm font-bold uppercase tracking-wider text-indigo-600">{{ $product->category->name }}</p>
                    <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-950 sm:text-4xl">{{ $product->name }}</h1>
                    <p class="mt-4 text-3xl font-extrabold text-slate-950">
                        {{ number_format((float) $product->price, 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }}
                        <span class="text-base font-semibold text-slate-500">{{ $product->currency }}</span>
                    </p>
                    <p class="mt-6 leading-7 text-slate-600">{{ $product->description ?: __('No description is available yet.') }}</p>

                    <div class="mt-8 rounded-2xl bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Sold by') }}</p>
                        <p class="mt-1 font-bold text-slate-900">{{ $product->store->name }}</p>
                        @if ($product->store->city)
                            <p class="mt-1 text-sm text-slate-500">{{ $product->store->city }}</p>
                        @endif
                    </div>

                    <p class="mt-4 text-sm {{ $product->stock > 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                        {{ $product->stock > 0 ? __('In stock') : __('Out of stock') }}
                    </p>
                    @if ($product->stock > 0)
                        <form method="POST" action="{{ route('cart.items.store', $product) }}" class="mt-6 flex flex-wrap items-end gap-3">
                            @csrf
                            <label class="text-sm font-semibold text-slate-700">
                                {{ __('Quantity') }}
                                <input type="number" name="quantity" value="{{ old('quantity', 1) }}" min="1" max="{{ $product->stock }}" required class="sombra-input mt-1 w-24 rounded-xl">
                            </label>
                            <button type="submit" class="sombra-btn-primary rounded-xl px-5 py-3">{{ __('Add to cart') }}</button>
                        </form>
                        @error('quantity')
                            <p class="mt-2 text-sm font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    @else
                        <p class="mt-6 rounded-xl bg-slate-100 p-4 text-sm text-slate-600">{{ __('This product is currently unavailable.') }}</p>
                    @endif
                </div>
            </div>
        </main>
    </body>
</html>
