<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="{{ __('Discover :name on Somba Market.', ['name' => $product->name]) }}">
        <meta name="theme-color" content="#f97316">
        <title>{{ $product->name }} — {{ config('app.name', 'Somba Market') }}</title>
        <link rel="preconnect" href="https://images.unsplash.com">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="public-market min-h-screen bg-slate-50 text-slate-900 antialiased">
        @include('components.public-navigation')

        <main class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <x-public-breadcrumbs :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('All products'), 'url' => route('home') . '#boutique'],
                ['label' => $product->name],
            ]" />
            <a href="{{ route('home') }}#boutique" class="mb-5 inline-flex items-center gap-2 rounded-xl bg-orange-50 px-3 py-2 text-sm font-semibold text-orange-700 transition hover:bg-orange-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/40">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12" /></svg>
                {{ __('Back to the shop') }}
            </a>
            <div class="grid overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm md:grid-cols-2">
                <div class="min-h-72 bg-slate-100 md:min-h-[520px]">
                    @if ($product->image_url)
                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="h-full min-h-72 w-full object-cover md:min-h-[520px]">
                    @else
                        <div class="flex h-full min-h-72 items-center justify-center text-sm text-slate-500 md:min-h-[520px]">{{ __('Image unavailable') }}</div>
                    @endif
                </div>
                <div class="flex flex-col justify-center p-6 sm:p-10">
                    <p class="text-sm font-bold uppercase tracking-wider text-orange-600">{{ $product->category->name }}</p>
                    <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-950 sm:text-4xl">{{ $product->name }}</h1>
                    <p class="mt-4 text-3xl font-extrabold text-slate-950">
                        {{ number_format((float) $product->price, 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }}
                        <span class="text-base font-semibold text-slate-500">{{ $product->currency }}</span>
                    </p>
                    <p class="mt-6 leading-7 text-slate-600">{{ $product->description ?: __('No description is available yet.') }}</p>

                    <div class="mt-8 rounded-2xl bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Sold by') }}</p>
                        <a href="{{ route('stores.show', $product->store->slug) }}" class="mt-1 inline-block font-bold text-slate-900 transition hover:text-orange-700">{{ $product->store->name }}</a>
                        @if ($product->store->city)
                            <p class="mt-1 text-sm text-slate-500">{{ $product->store->city }}</p>
                        @endif
                        @if ($product->store->address)
                            <p class="mt-1 text-sm text-slate-500">{{ $product->store->address }}</p>
                        @endif
                        @if ($product->store->latitude !== null && $product->store->longitude !== null)
                            <a href="https://www.google.com/maps/dir/?api=1&amp;destination={{ $product->store->latitude }},{{ $product->store->longitude }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-flex text-sm font-bold text-orange-700 hover:text-orange-900">{{ __('Get directions') }} →</a>
                        @endif
                    </div>
                    @auth
                        @if (auth()->user()->hasRole('customer'))
                            <form method="POST" action="{{ route('customer.favorites.'.($isFavorite ? 'destroy' : 'store'), ['product', $product->slug]) }}" class="mt-4">
                                @csrf
                                @if ($isFavorite) @method('DELETE') @endif
                                <button class="rounded-xl border border-orange-200 px-4 py-2.5 text-sm font-bold text-orange-800 transition hover:bg-orange-50">
                                    {{ $isFavorite ? __('Remove from favorites') : __('Add to favorites') }}
                                </button>
                            </form>
                        @endif
                    @endauth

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
