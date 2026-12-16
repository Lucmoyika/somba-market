<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="{{ __('Discover :name on Somba Market.', ['name' => $product->name]) }}">
        <meta name="theme-color" content="#f97316">
        @include('components.pwa-head')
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
                <div class="bg-slate-100 p-4 sm:p-6">
                    @if ($images->isNotEmpty())
                        <div class="grid gap-3">
                            @foreach ($images as $image)
                                <img src="{{ $image }}" alt="{{ $product->name }} — {{ __('Image :number', ['number' => $loop->iteration]) }}" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif decoding="async" class="{{ $loop->first ? 'h-72 md:h-[420px]' : 'h-32' }} w-full rounded-2xl object-cover">
                            @endforeach
                        </div>
                    @else
                        <div class="flex h-72 items-center justify-center rounded-2xl bg-white text-sm text-slate-500 md:h-[520px]">{{ __('Image unavailable') }}</div>
                    @endif
                </div>
                <div class="flex flex-col justify-center p-6 sm:p-10">
                    <p class="text-sm font-bold uppercase tracking-wider text-orange-600">{{ $product->category->name }}</p>
                    @if ($product->brand)
                        <p class="mt-2 text-sm font-semibold text-slate-500">{{ __('Brand') }}: {{ $product->brand }}</p>
                    @endif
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

            <section class="mt-8 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-extrabold text-slate-950">{{ __('Verified customer reviews') }}</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            @if ($product->reviews_count > 0)
                                {{ number_format((float) $product->reviews_avg_rating, 1) }} / 5 · {{ trans_choice(':count review|:count reviews', $product->reviews_count, ['count' => $product->reviews_count]) }}
                            @else
                                {{ __('No verified reviews yet.') }}
                            @endif
                        </p>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-800">{{ __('Only customers who confirm receipt can review.') }}</span>
                </div>

                @if ($reviews->isNotEmpty())
                    <ul class="mt-5 divide-y divide-slate-100">
                        @foreach ($reviews as $review)
                            <li class="py-4 first:pt-0 last:pb-0">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="font-bold text-slate-900">{{ $review->rating }} / 5</p>
                                    <time datetime="{{ $review->created_at->toAtomString() }}" class="text-xs text-slate-500">{{ $review->created_at->format('Y-m-d') }}</time>
                                </div>
                                @if ($review->body)
                                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $review->body }}</p>
                                @endif
                                <p class="mt-2 text-xs font-semibold text-emerald-700">{{ __('Verified purchase') }}</p>
                            </li>
                        @endforeach
                    </ul>
                    @if ($reviews->hasPages())
                        <div class="mt-5">{{ $reviews->links() }}</div>
                    @endif
                @endif
            </section>
        </main>
    </body>
</html>
