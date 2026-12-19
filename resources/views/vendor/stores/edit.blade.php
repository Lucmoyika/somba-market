<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">{{ __('Vendor workspace') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Edit store') }}: {{ $store->name }}</h1>
        </div>
    </x-slot>
    <main class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <section class="sombra-card p-6 sm:p-8">
            <p class="mb-6 text-sm text-slate-600 dark:text-slate-400">{{ __('Saving changes sends the store back for admin review.') }}</p>
            <form method="POST" action="{{ route('vendor.stores.update', $store) }}" data-confirmation data-confirm-title="{{ __('Save store changes') }}" data-confirm-message="{{ __('Saving these store changes resubmits the store for review.') }}" data-confirm-item="{{ $store->name }}" data-confirm-label="{{ __('Save changes') }}" data-confirm-variant="neutral">
                @csrf
                @method('PUT')
                @include('vendor.stores.form', ['submitLabel' => __('Save changes')])
            </form>
        </section>
    </main>
</x-app-layout>
