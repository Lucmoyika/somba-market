@php
    $categories = ['Tout', 'Alimentation', 'Mode', 'Maison', 'Électronique'];

    $products = [
        [
            'name' => 'Panier de produits frais',
            'category' => 'Alimentation',
            'vendor' => 'Le Jardin du Marché',
            'price' => 18500,
            'image' => 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=900&q=85',
            'alt' => 'Légumes frais et colorés',
            'badge' => 'Produits frais',
        ],
        [
            'name' => 'Café fraîchement moulu',
            'category' => 'Alimentation',
            'vendor' => 'Café du Congo',
            'price' => 12000,
            'image' => 'https://images.unsplash.com/photo-1445116572660-236099ec97a0?auto=format&fit=crop&w=900&q=85',
            'alt' => 'Tasse de café fraîchement préparé',
            'badge' => 'Sélection locale',
        ],
        [
            'name' => 'Pain artisanal',
            'category' => 'Alimentation',
            'vendor' => 'La Bonne Fournée',
            'price' => 4500,
            'image' => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?auto=format&fit=crop&w=900&q=85',
            'alt' => 'Pain artisanal tout juste sorti du four',
            'badge' => 'Fait du jour',
        ],
        [
            'name' => 'Sac à dos urbain',
            'category' => 'Mode',
            'vendor' => 'Atelier Kin',
            'price' => 32000,
            'image' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=85',
            'alt' => 'Sac à dos pour la ville',
            'badge' => 'Nouveauté',
        ],
        [
            'name' => 'Baskets du quotidien',
            'category' => 'Mode',
            'vendor' => 'Style & Vous',
            'price' => 48000,
            'image' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=900&q=85',
            'alt' => 'Baskets rouges',
            'badge' => 'Populaire',
        ],
        [
            'name' => 'Casque audio sans fil',
            'category' => 'Électronique',
            'vendor' => 'Tech Maison',
            'price' => 67500,
            'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=900&q=85',
            'alt' => 'Casque audio sans fil',
            'badge' => 'Bon plan',
        ],
        [
            'name' => 'Lampe de table',
            'category' => 'Maison',
            'vendor' => 'Maison & Déco',
            'price' => 27000,
            'image' => 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=900&q=85',
            'alt' => 'Lampe de table pour la maison',
            'badge' => 'Idée déco',
        ],
        [
            'name' => 'Montre minimaliste',
            'category' => 'Mode',
            'vendor' => 'Atelier Kin',
            'price' => 55000,
            'image' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=85',
            'alt' => 'Montre-bracelet minimaliste',
            'badge' => 'Coup de cœur',
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Découvrez Somba Market, le marché en ligne des produits et commerces près de chez vous.">
        <meta name="theme-color" content="#4f46e5">
        <title>{{ config('app.name', 'Somba Market') }} — Le marché près de chez vous</title>
        <link rel="preconnect" href="https://images.unsplash.com">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-white text-slate-900 antialiased">
        <header class="border-b border-slate-100 bg-white">
            <nav class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8" aria-label="Navigation principale">
                <a href="#accueil" class="flex items-center gap-3" aria-label="Somba Market — accueil">
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-indigo-600 text-lg font-extrabold text-white shadow-lg shadow-indigo-600/20">S</span>
                    <span>
                        <span class="block text-lg font-extrabold tracking-tight text-slate-950">Somba Market</span>
                        <span class="block text-xs text-slate-500">Le marché près de chez vous</span>
                    </span>
                </a>

                <div class="order-3 flex w-full items-center gap-5 overflow-x-auto whitespace-nowrap text-sm font-medium text-slate-600 sm:order-none sm:w-auto">
                    <a href="#accueil" class="transition hover:text-indigo-600">Accueil</a>
                    <a href="#boutique" class="transition hover:text-indigo-600">Boutique</a>
                    <a href="#categories" class="transition hover:text-indigo-600">Catégories</a>
                    <a href="#fonctionnement" class="transition hover:text-indigo-600">Comment ça marche</a>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-indigo-600 sm:px-4">Connexion</a>
                    @endif
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="sombra-btn-primary rounded-xl px-4 py-2.5">Créer un compte</a>
                    @endif
                </div>
            </nav>
        </header>

        <main>
            <section id="accueil" class="overflow-hidden bg-indigo-50/60">
                <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-[1fr_0.95fr] lg:items-center lg:px-8 lg:py-20">
                    <div class="relative z-10">
                        <p class="inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-white px-3.5 py-2 text-xs font-bold uppercase tracking-[0.16em] text-indigo-700 shadow-sm">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                            Le commerce local, simplement
                        </p>
                        <h1 class="mt-6 max-w-2xl text-4xl font-extrabold leading-tight tracking-tight text-slate-950 sm:text-5xl lg:text-6xl">
                            Tout ce que vous aimez, <span class="text-indigo-600">près de chez vous.</span>
                        </h1>
                        <p class="mt-5 max-w-xl text-base leading-7 text-slate-600 sm:text-lg sm:leading-8">
                            Découvrez les produits des commerces locaux, comparez les offres et trouvez facilement votre prochain coup de cœur.
                        </p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            <a href="#boutique" class="sombra-btn-primary gap-2 rounded-xl px-5 py-3">
                                Explorer la boutique
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="sombra-btn-secondary rounded-xl px-5 py-3">Vendre sur Somba</a>
                            @endif
                        </div>
                        <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3 text-sm text-slate-600">
                            <span class="inline-flex items-center gap-2">
                                <svg class="h-5 w-5 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                                Des vendeurs de proximité
                            </span>
                            <span class="inline-flex items-center gap-2">
                                <svg class="h-5 w-5 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                                Des achats en toute simplicité
                            </span>
                        </div>
                    </div>

                    <div class="relative mx-auto w-full max-w-xl">
                        <div class="absolute -left-8 top-10 h-40 w-40 rounded-full bg-amber-200/70 blur-3xl"></div>
                        <div class="absolute -bottom-8 -right-6 h-48 w-48 rounded-full bg-indigo-300/60 blur-3xl"></div>
                        <div class="relative overflow-hidden rounded-[2rem] bg-slate-200 shadow-2xl shadow-indigo-900/10">
                            <img
                                src="https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=1400&q=90"
                                alt="Étal de marché avec des produits frais et colorés"
                                fetchpriority="high"
                                class="h-[340px] w-full object-cover sm:h-[440px]"
                            >
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/60 via-transparent to-transparent"></div>
                            <div class="absolute inset-x-0 bottom-0 flex items-end justify-between gap-4 p-5 text-white sm:p-7">
                                <div>
                                    <p class="text-sm font-medium text-white/80">Les bonnes trouvailles commencent ici</p>
                                    <p class="mt-1 text-xl font-bold sm:text-2xl">Une sélection pour vous</p>
                                </div>
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-white/20 backdrop-blur-md" aria-hidden="true">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                                </span>
                            </div>
                        </div>
                        <div class="absolute -bottom-5 left-4 rounded-2xl border border-slate-100 bg-white p-3.5 shadow-xl sm:-left-5 sm:p-4">
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700" aria-hidden="true">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 7h13v11H3zM16 11h3l3 3v4h-6z"/><circle cx="7.5" cy="18.5" r="1.5"/><circle cx="18.5" cy="18.5" r="1.5"/></svg>
                                </span>
                                <span>
                                    <span class="block text-sm font-bold text-slate-900">À votre rythme</span>
                                    <span class="block text-xs text-slate-500">Parcourez, choisissez, profitez</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section id="categories" class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="sombra-section-title">À découvrir</p>
                        <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">Parcourez les catégories</h2>
                    </div>
                    <a href="#boutique" class="inline-flex items-center gap-2 text-sm font-bold text-indigo-600 transition hover:text-indigo-700">
                        Voir la sélection
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </a>
                </div>

                <div class="mt-7 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach (array_slice($categories, 1) as $category)
                        <button
                            type="button"
                            x-data
                            x-on:click="$dispatch('somba-category', @js($category)); document.getElementById('boutique').scrollIntoView({ behavior: 'smooth' })"
                            class="group flex min-h-24 items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-left shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-lg hover:shadow-indigo-950/5 sm:p-5"
                        >
                            <span class="font-bold text-slate-800 group-hover:text-indigo-700">{{ $category }}</span>
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 transition group-hover:bg-indigo-600 group-hover:text-white" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </span>
                        </button>
                    @endforeach
                </div>
            </section>

            <section id="boutique" class="bg-slate-50 py-14 sm:py-16">
                <div
                    class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"
                    x-data="{
                        query: '',
                        activeCategory: 'Tout',
                        products: @js($products),
                        matches(product) {
                            const term = this.query.trim().toLocaleLowerCase();
                            const text = [product.name, product.category, product.vendor].join(' ').toLocaleLowerCase();
                            return (this.activeCategory === 'Tout' || product.category === this.activeCategory) && (!term || text.includes(term));
                        }
                    }"
                    x-on:somba-category.window="activeCategory = $event.detail"
                >
                    <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                        <div>
                            <p class="sombra-section-title">Sélection du moment</p>
                            <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">Les trouvailles à ne pas manquer</h2>
                            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Un aperçu des produits que vous pourrez découvrir auprès des vendeurs locaux.</p>
                        </div>
                        <label class="relative block w-full md:max-w-sm">
                            <span class="sr-only">Rechercher un produit ou une boutique</span>
                            <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                            <input
                                type="search"
                                x-model.debounce.150ms="query"
                                placeholder="Produit, catégorie, boutique..."
                                class="sombra-input rounded-xl bg-white py-3 pl-11 pr-4"
                            >
                        </label>
                    </div>

                    <div class="mt-6 flex gap-2 overflow-x-auto pb-2" aria-label="Filtrer par catégorie">
                        @foreach ($categories as $category)
                            <button
                                type="button"
                                x-on:click="activeCategory = @js($category)"
                                x-bind:class="activeCategory === @js($category) ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-200 hover:text-indigo-700'"
                                class="shrink-0 rounded-full border px-4 py-2 text-sm font-semibold transition"
                                x-bind:aria-pressed="activeCategory === @js($category)"
                            >{{ $category }}</button>
                        @endforeach
                    </div>

                    <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($products as $product)
                            <article
                                x-show="matches(@js($product))"
                                class="group overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-xl hover:shadow-slate-900/10"
                            >
                                <div class="relative overflow-hidden bg-slate-100">
                                    <img
                                        src="{{ $product['image'] }}"
                                        alt="{{ $product['alt'] }}"
                                        loading="lazy"
                                        class="h-56 w-full object-cover transition duration-500 group-hover:scale-105"
                                    >
                                    <span class="absolute left-3 top-3 rounded-full bg-white/95 px-3 py-1.5 text-xs font-bold text-indigo-700 shadow-sm">{{ $product['badge'] }}</span>
                                    <span class="absolute right-3 top-3 rounded-full bg-white/90 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $product['category'] }}</span>
                                </div>
                                <div class="p-4">
                                    <p class="text-xs font-medium text-slate-500">{{ $product['vendor'] }}</p>
                                    <h3 class="mt-1 truncate font-bold text-slate-900">{{ $product['name'] }}</h3>
                                    <div class="mt-4 flex items-center justify-between gap-3">
                                        <p class="font-extrabold text-slate-950">{{ number_format($product['price'], 0, ',', ' ') }} <span class="text-sm font-semibold text-slate-500">FC</span></p>
                                        @if (Route::has('register'))
                                            <a href="{{ route('register') }}" class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 px-3 py-2 text-xs font-bold text-indigo-700 transition hover:bg-indigo-600 hover:text-white" aria-label="Découvrir {{ $product['name'] }}">
                                                Découvrir
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div x-cloak x-show="!products.some((product) => matches(product))" class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                        <p class="font-bold text-slate-900">Aucun produit trouvé</p>
                        <p class="mt-1 text-sm text-slate-500">Essayez un autre mot-clé ou choisissez une autre catégorie.</p>
                    </div>

                    <p class="mt-6 text-center text-xs text-slate-500">Catalogue de démonstration — ces exemples seront remplacés par les produits de la base de données.</p>
                </div>
            </section>

            <section id="fonctionnement" class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 sm:py-16">
                <div class="rounded-[2rem] bg-slate-950 px-6 py-10 text-white sm:px-10 lg:px-14 lg:py-12">
                    <div class="grid gap-10 lg:grid-cols-[0.9fr_1.1fr] lg:items-center">
                        <div>
                            <p class="text-sm font-bold uppercase tracking-[0.18em] text-indigo-300">Simple comme bonjour</p>
                            <h2 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">Le commerce local, à portée de clic.</h2>
                            <p class="mt-4 max-w-lg leading-7 text-slate-300">Somba Market rapproche les acheteurs et les commerçants pour rendre chaque découverte plus simple.</p>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="mt-7 inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-indigo-700 transition hover:bg-indigo-50">
                                    Rejoindre Somba Market
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                                </a>
                            @endif
                        </div>
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-500/20 text-indigo-200" aria-hidden="true">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                                </span>
                                <h3 class="mt-5 font-bold">Explorez</h3>
                                <p class="mt-2 text-sm leading-6 text-slate-300">Parcourez les catégories et trouvez ce qu'il vous faut.</p>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-500/20 text-indigo-200" aria-hidden="true">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 5h16v14H4zM8 9h8M8 13h5"/></svg>
                                </span>
                                <h3 class="mt-5 font-bold">Choisissez</h3>
                                <p class="mt-2 text-sm leading-6 text-slate-300">Découvrez les articles et leurs vendeurs.</p>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-500/20 text-indigo-200" aria-hidden="true">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 12 4 4L19 6"/></svg>
                                </span>
                                <h3 class="mt-5 font-bold">Connectez-vous</h3>
                                <p class="mt-2 text-sm leading-6 text-slate-300">Créez un compte pour commencer votre expérience.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t border-slate-100 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-5 px-4 py-7 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8">
                <a href="#accueil" class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-sm font-extrabold text-white">S</span>
                    <span class="font-bold text-slate-900">Somba Market</span>
                </a>
                <p class="text-sm text-slate-500">Le marché près de chez vous.</p>
                <div class="flex gap-5 text-sm font-medium text-slate-600">
                    <a href="#boutique" class="transition hover:text-indigo-600">Boutique</a>
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="transition hover:text-indigo-600">Connexion</a>
                    @endif
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="transition hover:text-indigo-600">Inscription</a>
                    @endif
                </div>
            </div>
            <p class="border-t border-slate-100 py-4 text-center text-xs text-slate-400">© {{ date('Y') }} Somba Market. Catalogue de démonstration.</p>
        </footer>
    </body>
</html>
