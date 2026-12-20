<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-orange-700">{{ __('Administration') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Boutiques') }}</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ __('Vérifiez les boutiques avant de les rendre visibles sur le marché.') }}</p>
        </div>
    </x-slot>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('success'))
            <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @error('store')
            <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                {{ $message }}
            </div>
        @enderror

        <form method="GET" action="{{ route('admin.stores.index') }}" class="sombra-card mb-5 grid gap-4 p-4 sm:grid-cols-[minmax(0,1fr)_220px_auto_auto] sm:items-end">
            <div>
                <label for="store-search" class="mb-1 block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Search') }}</label>
                <input id="store-search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Search stores by name, location or merchant') }}" class="sombra-input w-full">
            </div>
            <div>
                <label for="store-status" class="mb-1 block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Status') }}</label>
                <select id="store-status" name="status" class="sombra-input w-full">
                    <option value="">{{ __('All store statuses') }}</option>
                    <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>{{ __('Store pending') }}</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>{{ __('Store active') }}</option>
                    <option value="suspended" @selected(($filters['status'] ?? '') === 'suspended')>{{ __('Store suspended') }}</option>
                </select>
            </div>
            <button type="submit" class="sombra-btn-primary justify-center rounded-xl">{{ __('Filter') }}</button>
            @if (($filters['search'] ?? '') !== '' || ($filters['status'] ?? '') !== '')
                <a href="{{ route('admin.stores.index') }}" class="sombra-btn-secondary justify-center rounded-xl">{{ __('Clear filters') }}</a>
            @endif
        </form>

        <section class="sombra-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left dark:divide-slate-700">
                    <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500 dark:bg-slate-900 dark:text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-4">{{ __('Boutiques') }}</th>
                            <th scope="col" class="px-5 py-4">{{ __('Commerçant') }}</th>
                            <th scope="col" class="px-5 py-4">{{ __('Emplacement') }}</th>
                            <th scope="col" class="px-5 py-4">{{ __('Business category') }}</th>
                            <th scope="col" class="px-5 py-4">{{ __('Produits') }}</th>
                            <th scope="col" class="px-5 py-4">{{ __('Statut') }}</th>
                            <th scope="col" class="px-5 py-4 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($stores as $store)
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-bold text-slate-900 dark:text-white">{{ $store->name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $store->email ?: $store->phone ?: __('Coordonnées non renseignées') }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $store->vendor->name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $store->vendor->user->email }}</p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-600 dark:text-slate-300">
                                    {{ collect([$store->province, $store->city, $store->commune, $store->neighborhood, $store->avenue, $store->parcel_number])->filter()->join(', ') ?: __('Non renseigné') }}
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-600 dark:text-slate-300">{{ $store->businessCategory?->name ?: __('Business category not provided') }}</td>
                                <td class="px-5 py-4 text-sm text-slate-600 dark:text-slate-300">{{ $store->products_count }}</td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $store->status === 'active' ? 'bg-emerald-50 text-emerald-700' : ($store->status === 'pending' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') }}">
                                        {{ match ($store->status) { 'active' => __('Store active'), 'pending' => __('Store pending'), 'suspended' => __('Store suspended'), default => $store->status } }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-3 text-sm font-semibold">
                                        @if (Auth::user()->can('stores.moderate'))
                                            @if ($store->status !== 'active')
                                                <form method="POST" action="{{ route('admin.stores.activate', $store) }}" data-confirmation data-confirm-title="{{ __('Activate store') }}" data-confirm-message="{{ __('Activate this store and make it available to customers?') }}" data-confirm-item="{{ $store->name }}" data-confirm-label="{{ __('Activate') }}" data-confirm-variant="neutral">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="text-emerald-700 hover:text-emerald-900">{{ __('Activer') }}</button>
                                                </form>
                                            @endif
                                            @if ($store->status !== 'suspended')
                                                <form method="POST" action="{{ route('admin.stores.suspend', $store) }}" data-confirmation data-confirm-title="{{ __('Suspend store') }}" data-confirm-message="{{ __('Suspend this store and hide its products from customers?') }}" data-confirm-item="{{ $store->name }}" data-confirm-label="{{ __('Suspend') }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="text-rose-600 hover:text-rose-800">{{ __('Suspendre') }}</button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-14 text-center">
                                    <p class="font-bold text-slate-900 dark:text-white">{{ __('Aucune boutique enregistrée') }}</p>
                                    <p class="mt-1 text-sm text-slate-500">{{ __('Les boutiques créées par les commerçants apparaîtront ici.') }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                <x-pagination :paginator="$stores" />
            </div>
        </section>
    </main>
</x-app-layout>
