<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">{{ __('Administration') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Modifier :name', ['name' => $category->name]) }}</h1>
        </div>
    </x-slot>

    <main class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <section class="sombra-card p-6 sm:p-8">
            <form method="POST" action="{{ route('admin.categories.update', $category) }}" data-confirmation data-confirm-title="{{ __('Save category changes') }}" data-confirm-message="{{ __('Changing this category can affect product browsing and classification.') }}" data-confirm-item="{{ $category->name }}" data-confirm-label="{{ __('Save changes') }}" data-confirm-variant="neutral">
                @csrf
                @method('PUT')
                @include('admin.categories.form', ['submitLabel' => __('Enregistrer les modifications')])
            </form>
        </section>
    </main>
</x-app-layout>
