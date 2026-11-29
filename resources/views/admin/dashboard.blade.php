<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">Administration</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">Vue d’ensemble</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">Suivez les données réelles et les éléments à traiter sur Somba Market.</p>
        </div>
    </x-slot>

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Indicateurs de la plateforme">
            @foreach ([
                ['Commerçants', $vendorCount, 'En attente : '.$pendingVendorCount, 'bg-indigo-50 text-indigo-700'],
                ['Boutiques', $storeCount, 'En attente : '.$pendingStoreCount, 'bg-emerald-50 text-emerald-700'],
                ['Produits', $productCount, 'Brouillons : '.$draftProductCount, 'bg-amber-50 text-amber-700'],
                ['Catégories', $categoryCount, 'Inactives : '.$inactiveCategoryCount, 'bg-violet-50 text-violet-700'],
            ] as [$label, $count, $detail, $color])
                <article class="sombra-card p-5">
                    <p class="text-sm font-semibold text-slate-500 dark:text-slate-400">{{ $label }}</p>
                    <p class="mt-3 text-3xl font-extrabold text-slate-950 dark:text-white">{{ number_format($count) }}</p>
                    <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">{{ $detail }}</p>
                </article>
            @endforeach
        </section>

        <section class="sombra-card p-6 sm:p-8">
            <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-lg font-bold text-slate-950 dark:text-white">Gestion du catalogue</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-600 dark:text-slate-400">
                        Organisez les catégories utilisées par les vendeurs et vérifiez les boutiques et produits réellement enregistrés.
                    </p>
                </div>
                <a href="{{ route('admin.categories.index') }}" class="sombra-btn-primary shrink-0 rounded-xl">
                    Gérer les catégories
                </a>
            </div>

            <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <a href="{{ route('admin.categories.index') }}" class="rounded-2xl border border-slate-200 p-4 transition hover:border-indigo-300 hover:bg-indigo-50/50 dark:border-slate-700 dark:hover:bg-slate-800">
                    <p class="font-bold text-slate-900 dark:text-white">Catégories</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Créer, modifier, activer ou désactiver les catégories.</p>
                </a>
                <a href="{{ route('admin.stores.index') }}" class="rounded-2xl border border-slate-200 p-4 transition hover:border-indigo-300 hover:bg-indigo-50/50 dark:border-slate-700 dark:hover:bg-slate-800">
                    <p class="font-bold text-slate-900 dark:text-white">Boutiques</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Examiner, activer ou suspendre les boutiques.</p>
                </a>
                <a href="{{ route('admin.products.index') }}" class="rounded-2xl border border-slate-200 p-4 transition hover:border-indigo-300 hover:bg-indigo-50/50 dark:border-slate-700 dark:hover:bg-slate-800">
                    <p class="font-bold text-slate-900 dark:text-white">Produits</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Publier ou archiver les produits réels.</p>
                </a>
                <a href="{{ route('vendors.index') }}" class="rounded-2xl border border-slate-200 p-4 transition hover:border-indigo-300 hover:bg-indigo-50/50 dark:border-slate-700 dark:hover:bg-slate-800">
                    <p class="font-bold text-slate-900 dark:text-white">Commerçants</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Examiner les comptes et leurs statuts.</p>
                </a>
            </div>
        </section>

        <p class="text-center text-xs text-slate-500 dark:text-slate-400">
            Ces indicateurs proviennent de la base de données. Les exemples visuels de la page d’accueil ne sont pas comptabilisés.
        </p>
    </main>
</x-app-layout>
