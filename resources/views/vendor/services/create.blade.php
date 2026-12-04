<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">{{ __('Vendor workspace') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Add a service') }}</h1>
        </div>
    </x-slot>
    <main class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <section class="sombra-card p-6 sm:p-8">
            @if ($stores->isEmpty() || $categories->isEmpty())
                <p role="status" class="mb-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-900">{{ __('You need an active store and service categories before publishing a service.') }}</p>
            @endif
            <form method="POST" action="{{ route('vendor.services.store') }}">
                @csrf
                @include('vendor.services.form', ['service' => new \App\Models\StoreService(), 'editing' => false])
            </form>
        </section>
    </main>
</x-app-layout>
