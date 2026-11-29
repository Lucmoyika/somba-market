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
        class="flex w-full flex-col items-center justify-between gap-2 rounded-2xl border border-slate-100 bg-white p-2 shadow-[0_8px_24px_-12px_rgba(15,23,42,0.2)] dark:border-slate-800 dark:bg-slate-900 sm:w-auto sm:flex-row sm:rounded-full">
        <div class="flex w-full items-center justify-center gap-1 sm:w-auto">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-slate-300 dark:text-slate-600 sm:h-10 sm:w-10">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                </span>
            @elseif ($livewire)
                <button type="button" wire:click="previousPage" wire:loading.attr="disabled" aria-label="{{ __('pagination.previous') }}"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700 dark:text-slate-200 dark:hover:bg-slate-800 sm:h-10 sm:w-10">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                </button>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('pagination.previous') }}"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700 dark:text-slate-200 dark:hover:bg-slate-800 sm:h-10 sm:w-10">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                </a>
            @endif

            @foreach ($pageItems as $page)
                @if ($page === '…')
                    <span aria-hidden="true" class="hidden h-10 min-w-8 items-center justify-center text-sm text-slate-400 sm:inline-flex">…</span>
                @elseif ($page === $currentPage)
                    <span aria-current="page" class="inline-flex h-9 min-w-9 shrink-0 items-center justify-center rounded-full border border-indigo-300 bg-indigo-100 px-2 text-sm font-semibold text-indigo-800 dark:border-indigo-500 dark:bg-indigo-950 dark:text-indigo-200 sm:h-10 sm:min-w-10 sm:px-3">{{ $page }}</span>
                @elseif ($livewire)
                    <button type="button" wire:click="gotoPage({{ $page }})" wire:loading.attr="disabled"
                        class="{{ $page === 1 || $page === $lastPage ? 'inline-flex' : 'hidden sm:inline-flex' }} h-9 min-w-9 shrink-0 items-center justify-center rounded-full px-2 text-sm font-medium text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700 dark:text-slate-200 dark:hover:bg-slate-800 sm:h-10 sm:min-w-10 sm:px-3">
                        {{ $page }}
                    </button>
                @else
                    <a href="{{ $paginator->url($page) }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}"
                        class="{{ $page === 1 || $page === $lastPage ? 'inline-flex' : 'hidden sm:inline-flex' }} h-9 min-w-9 shrink-0 items-center justify-center rounded-full px-2 text-sm font-medium text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700 dark:text-slate-200 dark:hover:bg-slate-800 sm:h-10 sm:min-w-10 sm:px-3">
                        {{ $page }}
                    </a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages() && $livewire)
                <button type="button" wire:click="nextPage" wire:loading.attr="disabled" aria-label="{{ __('pagination.next') }}"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700 dark:text-slate-200 dark:hover:bg-slate-800 sm:h-10 sm:w-10">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                </button>
            @elseif ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('pagination.next') }}"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-slate-700 transition hover:bg-indigo-50 hover:text-indigo-700 dark:text-slate-200 dark:hover:bg-slate-800 sm:h-10 sm:w-10">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                </a>
            @else
                <span aria-disabled="true" aria-label="{{ __('pagination.next') }}"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-slate-300 dark:text-slate-600 sm:h-10 sm:w-10">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                </span>
            @endif
        </div>

        <label class="relative inline-flex h-10 w-full items-center justify-center rounded-full border border-slate-200 bg-slate-50 pl-4 pr-3 text-sm font-medium text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50/60 focus-within:border-indigo-400 focus-within:ring-2 focus-within:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200 dark:hover:border-slate-600 dark:hover:bg-slate-800 sm:w-auto">
            <span class="sr-only">{{ __('Items per page') }}</span>
            <select @if ($livewire) wire:model.live="perPage" @else onchange="window.location.href = this.value" @endif
                class="w-full cursor-pointer appearance-none border-0 bg-transparent py-1 pl-1 pr-8 text-center text-sm font-medium text-slate-700 focus:outline-none focus:ring-0 dark:text-slate-200 sm:w-auto"
                aria-label="{{ __('Items per page') }}">
                @foreach (\App\Support\PaginationSize::OPTIONS as $size)
                    <option value="{{ $livewire ? $size : request()->fullUrlWithQuery(['per_page' => $size, 'page' => 1]) }}"
                        @selected($paginator->perPage() === $size)>
                        {{ $size }} / {{ __('page') }}
                    </option>
                @endforeach
            </select>
            <svg class="pointer-events-none absolute right-3 h-4 w-4 text-slate-500 dark:text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m7 10 5 5 5-5" /></svg>
        </label>
    </nav>
@endif
