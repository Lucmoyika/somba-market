<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">{{ __('Vendor workspace') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Add a store') }}</h1>
        </div>
    </x-slot>
    <main class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <section class="sombra-card p-6 sm:p-8">
            <p class="mb-6 text-sm text-slate-600 dark:text-slate-400">{{ __('New stores are submitted to an administrator for approval before they become public.') }}</p>
            <form method="POST" action="{{ route('vendor.stores.store') }}">
                @csrf
                @include('vendor.stores.form', ['store' => new \App\Models\Store(), 'submitLabel' => __('Submit store for review')])
            </form>
        </section>
    </main>
</x-app-layout>
