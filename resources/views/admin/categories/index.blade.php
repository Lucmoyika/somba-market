<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-orange-700">{{ __('Administration') }}</p>
                <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Catégories') }}</h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ __('Manage product categories and the verified activity categories sellers can select.') }}</p>
            </div>
            <a href="{{ route('admin.categories.create') }}" class="sombra-btn-primary rounded-xl">{{ __('Ajouter une catégorie') }}</a>
        </div>
    </x-slot>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('success'))
            <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @error('category')
            <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                {{ $message }}
            </div>
        @enderror

        @if ($activeStoreCategoryCount === 0)
            <section role="status" class="mb-5 rounded-2xl border border-amber-300 bg-amber-50 p-5 text-amber-950">
                <h2 class="font-bold">{{ __('Seller applications are currently blocked') }}</h2>
                <p class="mt-2 text-sm leading-6">{{ __('No active business activity category is configured. Create an appropriate category or edit a verified one, then enable both “Category active” and “Business activity category”.') }}</p>
                <a href="{{ route('admin.categories.create') }}" class="mt-4 inline-flex rounded-xl bg-amber-900 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-800">{{ __('Create a business category') }}</a>
            </section>
        @endif

        <section class="sombra-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left dark:divide-slate-700">
                    <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500 dark:bg-slate-900 dark:text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-4">{{ __('Catégorie') }}</th>
                            <th scope="col" class="px-5 py-4">{{ __('Produits') }}</th>
                            <th scope="col" class="px-5 py-4">{{ __('Business activity category') }}</th>
                            <th scope="col" class="px-5 py-4">{{ __('Statut') }}</th>
                            <th scope="col" class="px-5 py-4 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($categories as $category)
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-bold text-slate-900 dark:text-white">{{ $category->name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $category->slug }}</p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-600 dark:text-slate-300">{{ $category->products_count }}</td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $category->is_store_category ? 'bg-orange-50 text-orange-800' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $category->is_store_category ? __('Yes') : __('No') }}
                                    </span>
                                    @if ($category->stores_count)
                                        <p class="mt-1 text-xs text-slate-500">{{ trans_choice('store', $category->stores_count, ['count' => $category->stores_count]) }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $category->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $category->is_active ? __('Category active') : __('Category inactive') }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-3 text-sm font-semibold">
                                        <a href="{{ route('admin.categories.edit', $category) }}" class="text-orange-700 hover:text-orange-900">{{ __('Modifier') }}</a>
                                        @if ($category->products_count === 0 && $category->stores_count === 0)
                                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirmation data-confirm-title="{{ __('Delete category') }}" data-confirm-message="{{ __('This action cannot be undone.') }}" data-confirm-item="{{ $category->name }}" data-confirm-label="{{ __('Delete') }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-rose-600 hover:text-rose-800">{{ __('Supprimer') }}</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-14 text-center">
                                    <p class="font-bold text-slate-900 dark:text-white">{{ __('Aucune catégorie') }}</p>
                                    <p class="mt-1 text-sm text-slate-500">{{ __('Créez une catégorie pour organiser les produits.') }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                <x-pagination :paginator="$categories" />
            </div>
        </section>
    </main>
</x-app-layout>
