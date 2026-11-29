<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">{{ __('Vendor workspace') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Add a product') }}</h1>
        </div>
    </x-slot>
    <main class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <section class="sombra-card p-6 sm:p-8">
            @if ($stores->isEmpty() || $categories->isEmpty())
                <div role="status" class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    {{ $stores->isEmpty() ? __('Create a store before adding products.') : __('There are no active categories available. Please contact an administrator.') }}
                </div>
            @endif
            <p class="mb-6 text-sm text-slate-600 dark:text-slate-400">{{ __('Products are saved as drafts and only become public after admin approval.') }}</p>
            <form method="POST" action="{{ route('vendor.products.store') }}">
                @csrf
                @include('vendor.products.form', ['product' => new \App\Models\Product(), 'submitLabel' => __('Save as draft'), 'editing' => false])
            </form>
        </section>
    </main>
</x-app-layout>
