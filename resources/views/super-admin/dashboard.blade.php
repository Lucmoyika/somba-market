<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-slate-800 dark:text-slate-200">
            {{ __('Platform owner dashboard') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <section class="rounded-3xl border border-indigo-100 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">{{ __('Platform control') }}</p>
                <h1 class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ __('Platform owner dashboard') }}</h1>
                <p class="mt-2 max-w-3xl text-sm text-slate-600 dark:text-slate-300">
                    {{ __('Manage access, marketplace roles, and platform settings from this protected workspace.') }}
                </p>
            </section>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ([
                    [__('Operational administrators'), $adminCount],
                    [__('Vendors'), $vendorCount],
                    [__('Stores awaiting review'), $pendingStoreCount],
                    [__('Products awaiting review'), $pendingProductCount],
                ] as [$label, $count])
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <p class="text-sm text-slate-500 dark:text-slate-400">{{ $label }}</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900 dark:text-white">{{ $count }}</p>
                    </section>
                @endforeach
            </div>

            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Platform access') }}</h2>
                <div class="mt-4 flex flex-wrap gap-3">
                    <a href="{{ route('super-admin.admins.index') }}" class="inline-flex rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">{{ __('Manage administrators') }}</a>
                    <a href="{{ route('super-admin.roles.index') }}" class="inline-flex rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">{{ __('Manage roles and permissions') }}</a>
                    <a href="{{ route('super-admin.settings.edit') }}" class="inline-flex rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">{{ __('Platform settings') }}</a>
                    @can('payments.view')
                        <a href="{{ route('admin.finance.index') }}" class="inline-flex rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">{{ __('Financial operations') }}</a>
                    @endcan
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
