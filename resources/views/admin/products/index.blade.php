<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-orange-700">{{ __('Administration') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Produits') }}</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ __('Contrôlez les produits réels soumis au catalogue public.') }}</p>
        </div>
    </x-slot>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('success'))
            <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @error('product')
            <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                {{ $message }}
            </div>
        @enderror

        <form method="GET" action="{{ route('admin.products.index') }}" class="sombra-card mb-5 grid gap-4 p-4 sm:grid-cols-[minmax(0,1fr)_220px_auto_auto] sm:items-end">
            <div>
                <label for="product-search" class="mb-1 block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Search') }}</label>
                <input id="product-search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Search products by name, SKU or store') }}" class="sombra-input w-full">
            </div>
            <div>
                <label for="product-status" class="mb-1 block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Status') }}</label>
                <select id="product-status" name="status" class="sombra-input w-full">
                    <option value="">{{ __('All product statuses') }}</option>
                    <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>{{ __('Brouillon') }}</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>{{ __('Publié') }}</option>
                    <option value="archived" @selected(($filters['status'] ?? '') === 'archived')>{{ __('Archivé') }}</option>
                </select>
            </div>
            <button type="submit" class="sombra-btn-primary justify-center rounded-xl">{{ __('Filter') }}</button>
            @if (($filters['search'] ?? '') !== '' || ($filters['status'] ?? '') !== '')
                <a href="{{ route('admin.products.index') }}" class="sombra-btn-secondary justify-center rounded-xl">{{ __('Clear filters') }}</a>
            @endif
        </form>

        <section class="sombra-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left dark:divide-slate-700">
                    <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500 dark:bg-slate-900 dark:text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-4">{{ __('Product') }}</th>
                            <th scope="col" class="px-5 py-4">{{ __('Boutiques') }}</th>
                            <th scope="col" class="px-5 py-4">{{ __('Catégorie') }}</th>
                            <th scope="col" class="px-5 py-4">{{ __('Price') }}</th>
                            <th scope="col" class="px-5 py-4">{{ __('Statut') }}</th>
                            <th scope="col" class="px-5 py-4 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($products as $product)
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-bold text-slate-900 dark:text-white">{{ $product->name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ __('Stock : :count', ['count' => $product->stock]) }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $product->store->name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $product->store->vendor->name }}</p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-600 dark:text-slate-300">{{ $product->category->name }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-700 dark:text-slate-200">
                                    {{ number_format((float) $product->price, 0, ',', ' ') }} {{ $product->currency }}
                                </td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $product->status === 'active' ? 'bg-emerald-50 text-emerald-700' : ($product->status === 'draft' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') }}">
                                        {{ __(match ($product->status) { 'active' => 'Publié', 'draft' => 'Brouillon', 'archived' => 'Archivé', default => $product->status }) }}
                                    </span>
                                    @if ($product->is_featured)
                                        <span class="mt-2 inline-flex rounded-full bg-orange-50 px-3 py-1 text-xs font-bold text-orange-700">{{ __('Featured') }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-3 text-sm font-semibold">
                                        @if (Auth::user()->can('products.moderate'))
                                            @if ($product->is_featured || ($product->status === 'active' && $product->stock > 0 && $product->store->isActive() && $product->store->vendor->isActive() && $product->category->is_active))
                                                <form
                                                    method="POST"
                                                    action="{{ route('admin.products.featured', $product) }}"
                                                    data-confirmation
                                                    data-confirm-title="{{ $product->is_featured ? __('Remove from featured') : __('Feature on storefront') }}"
                                                    data-confirm-message="{{ __('This changes the product visibility on the storefront.') }}"
                                                    data-confirm-item="{{ $product->name }}"
                                                    data-confirm-label="{{ $product->is_featured ? __('Remove from featured') : __('Feature on storefront') }}"
                                                    data-confirm-variant="neutral"
                                                >
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="text-orange-700 hover:text-orange-900">{{ $product->is_featured ? __('Remove from featured') : __('Feature on storefront') }}</button>
                                                </form>
                                            @endif
                                            @if ($product->status !== 'active')
                                                <form method="POST" action="{{ route('admin.products.activate', $product) }}" data-confirmation data-confirm-title="{{ __('Publish product') }}" data-confirm-message="{{ __('Publish this product to the storefront?') }}" data-confirm-item="{{ $product->name }}" data-confirm-label="{{ __('Publish') }}" data-confirm-variant="neutral">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="text-emerald-700 hover:text-emerald-900">{{ __('Publier') }}</button>
                                                </form>
                                            @endif
                                            @if ($product->status !== 'archived')
                                                <form method="POST" action="{{ route('admin.products.archive', $product) }}" data-confirmation data-confirm-title="{{ __('Archive product') }}" data-confirm-message="{{ __('Archive this product from the storefront?') }}" data-confirm-item="{{ $product->name }}" data-confirm-label="{{ __('Archive') }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="text-rose-600 hover:text-rose-800">{{ __('Archiver') }}</button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-14 text-center">
                                    <p class="font-bold text-slate-900 dark:text-white">{{ __('Aucun produit réel enregistré') }}</p>
                                    <p class="mt-1 text-sm text-slate-500">{{ __('Les exemples de la page d’accueil ne sont pas inclus dans cette liste.') }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                <x-pagination :paginator="$products" />
            </div>
        </section>
    </main>
</x-app-layout>
