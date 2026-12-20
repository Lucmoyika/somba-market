<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-slate-800 dark:text-slate-200">{{ __('Catalog import') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">{{ $errors->first() }}</div>
            @endif

            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="grid gap-6 lg:grid-cols-3">
                    <div class="lg:col-span-2">
                        <h1 class="text-lg font-semibold">{{ __('Preview a CSV, XLSX or JSON catalog') }}</h1>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                            {{ __('Required columns/keys: name, description, price, currency, stock, category_slug. Optional: slug and sku. Maximum 500 rows and 5 MB. Products are always imported as drafts and require administrator moderation.') }}
                        </p>
                        <form method="POST" action="{{ route('vendor.catalog-imports.preview') }}" enctype="multipart/form-data" class="mt-5 grid gap-4 md:grid-cols-3">
                            @csrf
                            <label class="text-sm font-medium">
                                {{ __('Store') }}
                                <select name="store_id" required class="sombra-input mt-1 w-full rounded-xl">
                                    <option value="">{{ __('Choose a store') }}</option>
                                    @foreach ($stores as $store)
                                        <option value="{{ $store->id }}">{{ $store->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="text-sm font-medium">
                                {{ __('Catalog file') }}
                                <input type="file" name="file" accept=".csv,.txt,.xlsx,.json" required class="sombra-input mt-1 w-full rounded-xl">
                            </label>
                            <div class="flex items-end">
                                <button @disabled($stores->isEmpty()) class="sombra-btn-primary rounded-xl px-4 py-2.5 text-sm font-semibold disabled:opacity-50">{{ __('Validate and preview') }}</button>
                            </div>
                        </form>
                    </div>
                    <aside class="flex flex-col items-start rounded-2xl border border-orange-100 bg-orange-50/70 p-5 dark:border-orange-900/50 dark:bg-orange-950/30">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-orange-100 text-orange-800 dark:bg-orange-900/60 dark:text-orange-200" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                            </svg>
                        </span>
                        <h2 class="mt-4 font-bold text-slate-900 dark:text-white">{{ __('No catalog file yet?') }}</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">{{ __('Add a product manually instead. It will remain a draft until administrator moderation.') }}</p>
                        @if ($stores->isEmpty())
                            <a href="{{ route('vendor.stores.create') }}" class="sombra-btn-primary mt-4 rounded-xl px-4 py-2.5 text-sm font-semibold">{{ __('Create a store first') }}</a>
                        @else
                            <a href="{{ route('vendor.products.create') }}" class="sombra-btn-primary mt-4 rounded-xl px-4 py-2.5 text-sm font-semibold">{{ __('Add one product manually') }}</a>
                        @endif
                    </aside>
                </div>
            </section>

            @if ($preview)
                @php($hasErrors = collect($preview->rows)->contains(fn ($row) => $row['errors'] !== []))
                <section class="space-y-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-semibold">{{ __('Import preview') }} #{{ $preview->id }}</h2>
                            <p class="text-sm text-slate-500">{{ $preview->store->name }} · {{ strtoupper($preview->format) }} · {{ $preview->row_count }} {{ __('rows') }} · {{ __(ucfirst($preview->status)) }}</p>
                        </div>
                        @if ($preview->status === \App\Models\CatalogImport::STATUS_PREVIEWED)
                            <form method="POST" action="{{ route('vendor.catalog-imports.confirm', $preview) }}" data-confirmation data-confirm-title="{{ __('Import valid rows as drafts') }}" data-confirm-message="{{ __('This action creates draft products from the validated rows.') }}" data-confirm-item="{{ $preview->store->name }} · {{ $preview->row_count }} {{ __('rows') }}" data-confirm-label="{{ __('Import valid rows as drafts') }}" data-confirm-variant="neutral">
                                @csrf
                                <button @disabled($hasErrors) class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50">
                                    {{ __('Import valid rows as drafts') }}
                                </button>
                            </form>
                        @endif
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[900px] text-left text-sm">
                            <thead class="text-xs uppercase text-slate-500">
                                <tr><th class="py-2">{{ __('Row') }}</th><th>{{ __('Product') }}</th><th>{{ __('Category') }}</th><th>{{ __('Price') }}</th><th>{{ __('Stock') }}</th><th>{{ __('Validation') }}</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                @foreach ($preview->rows as $row)
                                    <tr>
                                        <td class="py-3">{{ $row['row_number'] }}</td>
                                        <td><span class="font-medium">{{ $row['data']['name'] ?: __('Unnamed product') }}</span><br><span class="text-xs text-slate-500">{{ $row['data']['slug'] }}</span></td>
                                        <td>{{ $row['data']['category_slug'] }}</td>
                                        <td>{{ $row['data']['price'] }} {{ $row['data']['currency'] }}</td>
                                        <td>{{ $row['data']['stock'] }}</td>
                                        <td>
                                            @if ($row['errors'] === [])
                                                <span class="text-emerald-700 dark:text-emerald-300">{{ __('Valid') }}</span>
                                            @else
                                                <ul class="list-inside list-disc text-red-700 dark:text-red-300">
                                                    @foreach ($row['errors'] as $error)<li>{{ $error }}</li>@endforeach
                                                </ul>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($hasErrors && $preview->status === \App\Models\CatalogImport::STATUS_PREVIEWED)
                        <p class="text-sm text-amber-700 dark:text-amber-300">{{ __('Nothing will be imported until every row is valid. Correct the source file and create a fresh preview.') }}</p>
                    @endif
                </section>
            @endif

            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-lg font-semibold">{{ __('Recent catalog imports') }}</h2>
                <div class="mt-4 divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse ($imports as $import)
                        <a href="{{ route('vendor.catalog-imports.index', ['import' => $import->id]) }}" class="flex flex-wrap justify-between gap-2 py-3 text-sm hover:text-orange-700">
                            <span>#{{ $import->id }} · {{ $import->store->name }} · {{ strtoupper($import->format) }} · {{ $import->row_count }} {{ __('rows') }}</span>
                            <span>{{ __(ucfirst($import->status)) }} · {{ $import->created_at->format('Y-m-d H:i') }}</span>
                        </a>
                    @empty
                        <p class="py-3 text-sm text-slate-500">{{ __('No catalog imports yet.') }}</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
