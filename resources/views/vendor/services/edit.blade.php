<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">{{ __('Vendor workspace') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Edit service') }}: {{ $service->name }}</h1>
        </div>
    </x-slot>
    <main class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <section class="sombra-card p-6 sm:p-8">
            <form method="POST" action="{{ route('vendor.services.update', $service) }}" data-confirmation data-confirm-title="{{ __('Save service changes') }}" data-confirm-message="{{ __('Saving these service changes updates the public offering.') }}" data-confirm-item="{{ $service->name }}" data-confirm-label="{{ __('Save changes') }}" data-confirm-variant="neutral">
                @csrf
                @method('PUT')
                @include('vendor.services.form', ['editing' => true])
            </form>
        </section>
    </main>
</x-app-layout>
