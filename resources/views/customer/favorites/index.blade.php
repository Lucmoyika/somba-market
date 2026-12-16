<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f97316">
        @include('components.pwa-head')
        <title>{{ __('My favorites') }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="public-market min-h-screen bg-slate-50 text-slate-900 antialiased">
        @include('components.public-navigation')
        <main class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <x-public-breadcrumbs :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('My account'), 'url' => route('customer.dashboard')],
                ['label' => __('My favorites')],
            ]" />
            <div class="mt-5">
                <h1 class="text-3xl font-extrabold text-slate-950">{{ __('My favorites') }}</h1>
                <p class="mt-2 text-slate-600">{{ __('Saved products, stores, and services stay linked to your account.') }}</p>
            </div>
            @if (session('success'))
                <p role="status" class="mt-5 rounded-xl bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{{ session('success') }}</p>
            @endif
            @if ($favorites->isEmpty())
                <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center">
                    <p class="font-bold text-slate-900">{{ __('No favorites yet') }}</p>
                    <a href="{{ route('home') }}#boutique" class="sombra-btn-primary mt-4 inline-flex rounded-xl px-5 py-3">{{ __('Browse products') }}</a>
                </div>
            @else
                <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($favorites as $favorite)
                        @php
                            $target = $favorite->favoritable;
                            $type = match (true) {
                                $target instanceof \App\Models\Product => 'product',
                                $target instanceof \App\Models\Store => 'store',
                                $target instanceof \App\Models\StoreService => 'service',
                                default => null,
                            };
                            $targetUrl = match ($type) {
                                'product' => route('products.show', $target->slug),
                                'store' => route('stores.show', $target->slug),
                                'service' => route('services.show', $target->slug),
                                default => null,
                            };
                        @endphp
                        @if ($target && $type)
                            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                <p class="text-xs font-bold uppercase tracking-wider text-orange-700">{{ __(ucfirst($type)) }}</p>
                                <h2 class="mt-2 text-lg font-extrabold text-slate-950">{{ $target->name }}</h2>
                                @if ($type === 'product')
                                    <p class="mt-1 text-sm text-slate-500">{{ $target->store->name }}</p>
                                @elseif ($type === 'service')
                                    <p class="mt-1 text-sm text-slate-500">{{ $target->store->name }}{{ $target->store->province ? ' · '.$target->store->province : '' }}</p>
                                @endif
                                <div class="mt-4 flex items-center justify-between gap-3">
                                    <a href="{{ $targetUrl }}" class="font-bold text-orange-700 hover:text-orange-900">{{ __('View details') }}</a>
                                    <form method="POST" action="{{ route('customer.favorites.destroy', [$type, $target->slug]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rounded-lg border border-rose-200 px-3 py-2 text-sm font-bold text-rose-700 hover:bg-rose-50">{{ __('Remove from favorites') }}</button>
                                    </form>
                                </div>
                            </article>
                        @endif
                    @endforeach
                </div>
                <div class="mt-6"><x-pagination :paginator="$favorites" /></div>
            @endif
        </main>
    </body>
</html>
