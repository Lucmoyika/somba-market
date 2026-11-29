<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">{{ __('Administration') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Nouvelle catégorie') }}</h1>
        </div>
    </x-slot>

    <main class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <section class="sombra-card p-6 sm:p-8">
            <form method="POST" action="{{ route('admin.categories.store') }}">
                @csrf
                @include('admin.categories.form', ['category' => new \App\Models\Category(), 'submitLabel' => __('Créer la catégorie')])
            </form>
        </section>
    </main>
</x-app-layout>
