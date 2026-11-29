@props([
    'paginator',
    'livewire' => false,
])

@php
    $currentPage = $paginator->currentPage();
    $lastPage = $paginator->lastPage();
    $pageItems = [];

    if ($lastPage <= 7) {
        $pageItems = range(1, $lastPage);
    } elseif ($currentPage <= 4) {
        $pageItems = [1, 2, 3, 4, 5, '…', $lastPage];
    } elseif ($currentPage >= $lastPage - 3) {
        $pageItems = [1, '…', $lastPage - 4, $lastPage - 3, $lastPage - 2, $lastPage - 1, $lastPage];
    } else {
        $pageItems = [1, '…', $currentPage - 1, $currentPage, $currentPage + 1, '…', $lastPage];
    }
@endphp

@if ($paginator->total() > 0)
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}"
        class="flex flex-col items-center justify-between gap-3 rounded-full border border-slate-100 bg-white p-2 shadow-[0_8px_24px_-12px_rgba(15,23,42,0.2)] dark:border-slate-800 dark:bg-slate-900 sm:flex-row">
        <div class="flex items-center justify-center gap-1">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-full text-slate-300 dark:text-slate-600">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                </span>
            @elseif ($livewire)
                <button type="button" wire:click="previousPage" wire:loading.attr="disabled" aria-label="{{ __('pagination.previous') }}"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-full text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700 dark:text-slate-200 dark:hover:bg-slate-800">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                </button>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('pagination.previous') }}"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-full text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700 dark:text-slate-200 dark:hover:bg-slate-800">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                </a>
            @endif

            @foreach ($pageItems as $page)
                @if ($page === '…')
                    <span aria-hidden="true" class="inline-flex h-10 min-w-8 items-center justify-center text-sm text-slate-400">…</span>
                @elseif ($page === $currentPage)
                    <span aria-current="page" class="inline-flex h-10 min-w-10 items-center justify-center rounded-full border border-indigo-300 bg-indigo-100 px-3 text-sm font-semibold text-indigo-800 dark:border-indigo-500 dark:bg-indigo-950 dark:text-indigo-200">{{ $page }}</span>
                @elseif ($livewire)
                    <button type="button" wire:click="gotoPage({{ $page }})" wire:loading.attr="disabled"
                        class="inline-flex h-10 min-w-10 items-center justify-center rounded-full px-3 text-sm font-medium text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700 dark:text-slate-200 dark:hover:bg-slate-800">
                        {{ $page }}
                    </button>
                @else
                    <a href="{{ $paginator->url($page) }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}"
                        class="inline-flex h-10 min-w-10 items-center justify-center rounded-full px-3 text-sm font-medium text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700 dark:text-slate-200 dark:hover:bg-slate-800">
                        {{ $page }}
                    </a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages() && $livewire)
                <button type="button" wire:click="nextPage" wire:loading.attr="disabled" aria-label="{{ __('pagination.next') }}"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-full text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700 dark:text-slate-200 dark:hover:bg-slate-800">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                </button>
            @elseif ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('pagination.next') }}"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-full text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700 dark:text-slate-200 dark:hover:bg-slate-800">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                </a>
            @else
                <span aria-disabled="true" aria-label="{{ __('pagination.next') }}"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-full text-slate-300 dark:text-slate-600">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                </span>
            @endif
        </div>

        <label class="inline-flex h-10 items-center gap-2 rounded-full border border-slate-200 px-3 text-sm text-slate-700 dark:border-slate-700 dark:text-slate-200">
            <span class="sr-only">{{ __('Items per page') }}</span>
            <select @if ($livewire) wire:model.live="perPage" @else onchange="window.location.href = this.value" @endif
                class="border-0 bg-transparent py-1 pl-1 pr-6 text-sm focus:ring-0 dark:bg-slate-900"
                aria-label="{{ __('Items per page') }}">
                @foreach (\App\Support\PaginationSize::OPTIONS as $size)
                    <option value="{{ $livewire ? $size : request()->fullUrlWithQuery(['per_page' => $size, 'page' => 1]) }}"
                        @selected($paginator->perPage() === $size)>
                        {{ $size }} / {{ __('page') }}
                    </option>
                @endforeach
            </select>
        </label>
    </nav>
@endif
