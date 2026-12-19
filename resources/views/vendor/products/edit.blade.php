<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">{{ __('Vendor workspace') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Edit product') }}: {{ $product->name }}</h1>
        </div>
    </x-slot>
    <main class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <section class="sombra-card p-6 sm:p-8">
            <p class="mb-6 text-sm text-slate-600 dark:text-slate-400">{{ __('Saving product changes returns it to draft status for admin review.') }}</p>
            <form method="POST" action="{{ route('vendor.products.update', $product) }}" data-confirmation data-confirm-title="{{ __('Save product changes') }}" data-confirm-message="{{ __('Saving these product changes returns it to draft for review.') }}" data-confirm-item="{{ $product->name }}" data-confirm-label="{{ __('Save changes') }}" data-confirm-variant="neutral">
                @csrf
                @method('PUT')
                @include('vendor.products.form', ['submitLabel' => __('Save changes'), 'editing' => true])
            </form>
        </section>
    </main>
</x-app-layout>
