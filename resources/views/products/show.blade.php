<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="{{ $product->name }} — découvrez ce produit sur Somba Market.">
        <meta name="theme-color" content="#4f46e5">
        <title>{{ $product->name }} — Somba Market</title>
        <link rel="preconnect" href="https://images.unsplash.com">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
        <header class="border-b border-slate-100 bg-white">
            <nav class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8" aria-label="Navigation principale">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 font-extrabold text-white">S</span>
                    <span class="font-extrabold text-slate-950">Somba Market</span>
                </a>
                <a href="{{ route('home') }}#boutique" class="text-sm font-semibold text-indigo-600 hover:text-indigo-700">Retour à la boutique</a>
            </nav>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <div class="grid overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm md:grid-cols-2">
                <div class="min-h-72 bg-slate-100 md:min-h-[520px]">
                    @if ($product->image_url)
                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="h-full min-h-72 w-full object-cover md:min-h-[520px]">
                    @else
                        <div class="flex h-full min-h-72 items-center justify-center text-sm text-slate-500 md:min-h-[520px]">Image non disponible</div>
                    @endif
                </div>
                <div class="flex flex-col justify-center p-6 sm:p-10">
                    <p class="text-sm font-bold uppercase tracking-wider text-indigo-600">{{ $product->category->name }}</p>
                    <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-950 sm:text-4xl">{{ $product->name }}</h1>
                    <p class="mt-4 text-3xl font-extrabold text-slate-950">
                        {{ number_format((float) $product->price, 2, ',', ' ') }}
                        <span class="text-base font-semibold text-slate-500">{{ $product->currency }}</span>
                    </p>
                    <p class="mt-6 leading-7 text-slate-600">{{ $product->description ?: 'Aucune description disponible pour le moment.' }}</p>

                    <div class="mt-8 rounded-2xl bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Vendu par</p>
                        <p class="mt-1 font-bold text-slate-900">{{ $product->store->name }}</p>
                        @if ($product->store->city)
                            <p class="mt-1 text-sm text-slate-500">{{ $product->store->city }}</p>
                        @endif
                    </div>

                    <p class="mt-4 text-sm {{ $product->stock > 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                        {{ $product->stock > 0 ? 'En stock' : 'Rupture de stock' }}
                    </p>
                    <p class="mt-8 rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-sm leading-6 text-indigo-900">
                        Le panier et la commande seront disponibles dans une prochaine étape.
                        @if ($product->is_demo)
                            Ce produit fait partie du catalogue de démonstration.
                        @endif
                    </p>
                </div>
            </div>
        </main>
    </body>
</html>
