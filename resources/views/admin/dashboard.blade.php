<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-orange-700">{{ __('Administration') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Vue d’ensemble') }}</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ __('Suivez les données réelles et les éléments à traiter sur Somba Market.') }}</p>
        </div>
    </x-slot>

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Platform metrics') }}">
            @foreach ([
                [__('Commerçants'), $vendorCount, __('En attente : :count', ['count' => $pendingVendorCount]), 'bg-orange-50 text-orange-800', 'vendors.view', route('vendors.index', ['status' => 'pending'])],
                [__('Boutiques'), $storeCount, __('En attente : :count', ['count' => $pendingStoreCount]), 'bg-emerald-50 text-emerald-700', 'stores.moderate', route('admin.stores.index', ['status' => 'pending'])],
                [__('Produits'), $productCount, __('Brouillons : :count', ['count' => $draftProductCount]), 'bg-amber-50 text-amber-700', 'products.moderate', route('admin.products.index', ['status' => 'draft'])],
                [__('Catégories'), $categoryCount, __('Inactives : :count', ['count' => $inactiveCategoryCount]), 'bg-orange-50 text-orange-800', 'catalog.categories.manage', route('admin.categories.index')],
            ] as [$label, $count, $detail, $color, $permission, $url])
                @if (Auth::user()->can($permission))
                <a href="{{ $url }}" class="sombra-card block p-5 transition hover:border-orange-300 hover:bg-orange-50/40 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:hover:bg-slate-800">
                    <p class="text-sm font-semibold text-slate-500 dark:text-slate-400">{{ $label }}</p>
                    <p class="mt-3 text-3xl font-extrabold text-slate-950 dark:text-white">{{ number_format($count) }}</p>
                    <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">{{ $detail }}</p>
                </a>
                @endif
            @endforeach
        </section>

        @if ($activeStoreCategoryCount === 0 && Auth::user()->can('catalog.categories.manage'))
            <section role="status" class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-amber-950">
                <h2 class="font-bold">{{ __('Seller applications are currently blocked') }}</h2>
                <p class="mt-2 text-sm leading-6">{{ __('Configure at least one verified, active business activity category before asking merchants to apply.') }}</p>
                <a href="{{ route('admin.categories.index') }}" class="mt-4 inline-flex rounded-xl bg-amber-900 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-800">{{ __('Configure business categories') }}</a>
            </section>
        @endif

        <section class="sombra-card p-6 sm:p-8">
            <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-lg font-bold text-slate-950 dark:text-white">{{ __('Gestion du catalogue') }}</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-600 dark:text-slate-400">
                        {{ __('Organisez les catégories utilisées par les vendeurs et vérifiez les boutiques et produits réellement enregistrés.') }}
                    </p>
                </div>
                @if (Auth::user()->can('catalog.categories.manage'))
                    <a href="{{ route('admin.categories.index') }}" class="sombra-btn-primary shrink-0 rounded-xl">{{ __('Gérer les catégories') }}</a>
                @endif
            </div>

            <div class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @can('payments.view')
                <a href="{{ route('admin.finance.index') }}" class="rounded-2xl border border-slate-200 p-4 transition hover:border-orange-300 hover:bg-orange-50/50 dark:border-slate-700 dark:hover:bg-slate-800">
                    <p class="font-bold text-slate-900 dark:text-white">{{ __('Financial operations') }}</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Review verified payments, vendor balances, settlements and refunds.') }}</p>
                </a>
                @endcan
                @if (Auth::user()->can('catalog.categories.manage'))
                <a href="{{ route('admin.categories.index') }}" class="rounded-2xl border border-slate-200 p-4 transition hover:border-orange-300 hover:bg-orange-50/50 dark:border-slate-700 dark:hover:bg-slate-800">
                    <p class="font-bold text-slate-900 dark:text-white">{{ __('Catégories') }}</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Créer, modifier, activer ou désactiver les catégories.') }}</p>
                </a>
                @endif
                @if (Auth::user()->can('stores.moderate'))
                <a href="{{ route('admin.stores.index', ['status' => 'pending']) }}" class="rounded-2xl border border-slate-200 p-4 transition hover:border-orange-300 hover:bg-orange-50/50 dark:border-slate-700 dark:hover:bg-slate-800">
                    <p class="font-bold text-slate-900 dark:text-white">{{ __('Boutiques') }} · {{ $pendingStoreCount }}</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Examiner, activer ou suspendre les boutiques.') }}</p>
                </a>
                @endif
                @if (Auth::user()->can('products.moderate'))
                <a href="{{ route('admin.products.index', ['status' => 'draft']) }}" class="rounded-2xl border border-slate-200 p-4 transition hover:border-orange-300 hover:bg-orange-50/50 dark:border-slate-700 dark:hover:bg-slate-800">
                    <p class="font-bold text-slate-900 dark:text-white">{{ __('Produits') }} · {{ $draftProductCount }}</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Publier ou archiver les produits réels.') }}</p>
                </a>
                @endif
                @if (Auth::user()->can('vendors.view'))
                <a href="{{ route('vendors.index', ['status' => 'pending']) }}" class="rounded-2xl border border-slate-200 p-4 transition hover:border-orange-300 hover:bg-orange-50/50 dark:border-slate-700 dark:hover:bg-slate-800">
                    <p class="font-bold text-slate-900 dark:text-white">{{ __('Review seller applications') }} · {{ $pendingVendorCount }}</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Open the vendor list to inspect applications. Pending: :count', ['count' => $pendingVendorCount]) }}</p>
                </a>
                @endif
            </div>
        </section>

        <p class="text-center text-xs text-slate-500 dark:text-slate-400">
            {{ __('Ces indicateurs proviennent de la base de données. Les exemples visuels de la page d’accueil ne sont pas comptabilisés.') }}
        </p>
    </main>
</x-app-layout>
