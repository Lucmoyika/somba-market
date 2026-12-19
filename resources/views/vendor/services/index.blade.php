<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">{{ __('Vendor workspace') }}</p>
                <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Your services') }}</h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ __('Publish quote or direct-booking services for your store province.') }}</p>
            </div>
            <a href="{{ route('vendor.services.create') }}" class="sombra-btn-primary rounded-xl">{{ __('Add a service') }}</a>
        </div>
    </x-slot>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('success'))
            <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
        @endif
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($services as $service)
                <article class="sombra-card flex flex-col p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-bold text-slate-950 dark:text-white">{{ $service->name }}</h2>
                            <p class="mt-1 text-sm text-slate-500">{{ $service->store->name }} · {{ $service->store->province ?: __('Province not set') }}</p>
                        </div>
                        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $service->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $service->status === 'active' ? __('Published') : __('Unpublished') }}</span>
                    </div>
                    <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">{{ $service->category ? __($service->category->name) : '' }}</p>
                    <p class="mt-2 text-sm text-slate-500">{{ $service->booking_mode === 'direct' ? __('Direct booking') : ($service->booking_mode === 'both' ? __('Quote or direct booking') : __('Request a quote')) }}</p>
                    <div class="mt-auto flex flex-wrap gap-3 border-t border-slate-100 pt-4 dark:border-slate-800">
                        <a href="{{ route('vendor.services.edit', $service) }}" class="font-semibold text-indigo-600 hover:text-indigo-800">{{ __('Edit') }}</a>
                        <form method="POST" action="{{ route('vendor.services.destroy', $service) }}" data-confirmation data-confirm-title="{{ __('Unpublish service') }}" data-confirm-message="{{ __('This action removes the service from public listings.') }}" data-confirm-item="{{ $service->name }}" data-confirm-label="{{ __('Unpublish') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="font-semibold text-rose-600 hover:text-rose-800">{{ __('Unpublish') }}</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center md:col-span-2 xl:col-span-3">
                    <p class="font-bold text-slate-900">{{ __('No services yet') }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ __('Add your first service to be discovered by customers in your province.') }}</p>
                </div>
            @endforelse
        </div>
        <div class="mt-6"><x-pagination :paginator="$services" /></div>
    </main>
</x-app-layout>
