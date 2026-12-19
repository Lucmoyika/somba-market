<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">{{ __('Vendor workspace') }}</p>
                <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Your products') }}</h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ __('Products are drafts until an administrator approves them.') }}</p>
            </div>
            <a href="{{ route('vendor.products.create') }}" class="sombra-btn-primary rounded-xl">{{ __('Add a product') }}</a>
        </div>
    </x-slot>
    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('success'))
            <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
        @endif
        @error('product')
            <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">{{ $message }}</div>
        @enderror

        <section class="sombra-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left dark:divide-slate-700">
                    <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500 dark:bg-slate-900 dark:text-slate-400">
                        <tr>
                            <th scope="col" class="px-5 py-4">{{ __('Product') }}</th>
                            <th scope="col" class="px-5 py-4">{{ __('Store') }}</th>
                            <th scope="col" class="px-5 py-4">{{ __('Category') }}</th>
                            <th scope="col" class="px-5 py-4">{{ __('Price') }}</th>
                            <th scope="col" class="px-5 py-4">{{ __('Status') }}</th>
                            <th scope="col" class="px-5 py-4 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($products as $product)
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-bold text-slate-900 dark:text-white">{{ $product->name }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ __('Stock: :count', ['count' => $product->stock]) }}</p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-600 dark:text-slate-300">{{ $product->store->name }}</td>
                                <td class="px-5 py-4 text-sm text-slate-600 dark:text-slate-300">{{ $product->category->name }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-700 dark:text-slate-200">{{ number_format((float) $product->price, 0, ',', ' ') }} {{ $product->currency }}</td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $product->status === 'active' ? 'bg-emerald-50 text-emerald-700' : ($product->status === 'draft' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') }}">{{ __(match ($product->status) { 'active' => 'Published', 'draft' => 'Draft', 'archived' => 'Archived', default => $product->status }) }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-3 text-sm font-semibold">
                                        <a href="{{ route('vendor.products.edit', $product) }}" class="text-indigo-600 hover:text-indigo-800">{{ __('Edit') }}</a>
                                        @if ($product->status !== 'active')
                                            <form method="POST" action="{{ route('vendor.products.destroy', $product) }}" data-confirmation data-confirm-title="{{ __('Delete product') }}" data-confirm-message="{{ __('This action cannot be undone.') }}" data-confirm-item="{{ $product->name }}" data-confirm-label="{{ __('Delete') }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-rose-600 hover:text-rose-800">{{ __('Delete') }}</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-14 text-center">
                                    <p class="font-bold text-slate-900 dark:text-white">{{ __('No products yet') }}</p>
                                    <p class="mt-1 text-sm text-slate-500">{{ __('Add a product to one of your stores and submit it for review.') }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                <x-pagination :paginator="$products" />
            </div>
        </section>
    </main>
</x-app-layout>
