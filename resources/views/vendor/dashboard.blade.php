@php($unreadNotificationCount = auth()->user()->unreadNotifications()->count())
<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">{{ __('Vendor workspace') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Your store overview') }}</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ __('Manage your stores and products, then submit them for review.') }}</p>
        </div>
    </x-slot>

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @if (! $vendor)
            <section role="status" class="sombra-card p-6">
                <h2 class="text-lg font-bold text-slate-950 dark:text-white">{{ __('Vendor profile required') }}</h2>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ __('Your vendor profile is not set up yet. Please contact the Somba Market team to activate your seller account.') }}</p>
            </section>
        @else
            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-label="{{ __('Vendor workspace statistics') }}">
                @foreach ([
                    [__('Stores'), $storeCount, __('Pending review: :count', ['count' => $pendingStoreCount]), 'bg-indigo-50 text-indigo-700'],
                    [__('Products'), $productCount, __('Drafts: :count', ['count' => $draftProductCount]), 'bg-amber-50 text-amber-700'],
                    [__('Vendor status'), __(ucfirst($vendor->status)), __('Only approved stores and products appear in the public catalog.'), 'bg-emerald-50 text-emerald-700'],
                ] as [$label, $count, $detail, $color])
                    <article class="sombra-card p-5">
                        <p class="text-sm font-semibold text-slate-500 dark:text-slate-400">{{ $label }}</p>
                        <p class="mt-3 text-3xl font-extrabold text-slate-950 dark:text-white">{{ is_numeric($count) ? number_format($count) : $count }}</p>
                        <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">{{ $detail }}</p>
                    </article>
                @endforeach
            </section>

            <section class="sombra-card p-6 sm:p-8">
                <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-lg font-bold text-slate-950 dark:text-white">{{ __('Your stores') }}</h2>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ __('A store must be approved before its products can be published.') }}</p>
                    </div>
                    <a href="{{ route('vendor.stores.create') }}" class="sombra-btn-primary shrink-0 rounded-xl">{{ __('Add a store') }}</a>
                </div>

                <div class="mt-6 grid gap-3 md:grid-cols-2">
                    @forelse ($stores as $store)
                        <a href="{{ route('vendor.stores.edit', $store) }}" class="rounded-2xl border border-slate-200 p-4 transition hover:border-indigo-300 hover:bg-indigo-50/50 dark:border-slate-700 dark:hover:bg-slate-800">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-bold text-slate-900 dark:text-white">{{ $store->name }}</p>
                                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">                                    {{ trans_choice('product', $store->products_count, ['count' => $store->products_count]) }}</p>
                                </div>
                                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $store->status === 'active' ? 'bg-emerald-50 text-emerald-700' : ($store->status === 'pending' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') }}">
                                    {{ __('Store '. $store->status) }}
                                </span>
                            </div>
                        </a>
                    @empty
                        <p class="rounded-2xl border border-dashed border-slate-300 p-6 text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">{{ __('You have not added a store yet.') }}</p>
                    @endforelse
                </div>

                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('vendor.notifications.index') }}" class="sombra-btn-secondary inline-flex items-center gap-2 rounded-xl">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                        {{ __('Notifications') }} @if ($unreadNotificationCount) ({{ $unreadNotificationCount }}) @endif
                    </a>
                    <a href="{{ route('vendor.messages.index') }}" class="sombra-btn-secondary inline-flex items-center gap-2 rounded-xl">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.4 8.4 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.4 8.4 0 01-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 01-.9-3.8A8.5 8.5 0 018.7 3.9a8.4 8.4 0 013.8-.9h.5a8.5 8.5 0 018 8v.5Z"/></svg>
                        {{ __('Messages') }} @if ($unreadNotificationCount) ({{ $unreadNotificationCount }}) @endif
                    </a>
                    <a href="{{ route('vendor.stores.index') }}" class="sombra-btn-secondary rounded-xl">{{ __('Manage stores') }}</a>
                    <a href="{{ route('vendor.products.index') }}" class="sombra-btn-secondary rounded-xl">{{ __('Manage products') }}</a>
                    <a href="{{ route('vendor.catalog-imports.index') }}" class="sombra-btn-secondary rounded-xl">{{ __('Import catalog') }}</a>
                    <a href="{{ route('vendor.orders.index') }}" class="sombra-btn-secondary rounded-xl">{{ __('Store orders') }}</a>
                    <a href="{{ route('vendor.services.index') }}" class="sombra-btn-secondary rounded-xl">{{ __('Manage services') }}</a>
                    <a href="{{ route('vendor.service-bookings.index') }}" class="sombra-btn-secondary rounded-xl">{{ __('Service requests') }}</a>
                </div>
            </section>
        @endif
    </main>
</x-app-layout>
