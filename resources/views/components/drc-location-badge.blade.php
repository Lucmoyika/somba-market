@props(['location' => null, 'hasCoordinates' => false])

<div class="inline-flex max-w-full items-center gap-3 rounded-2xl border border-sky-100 bg-white/95 px-3.5 py-3 shadow-sm">
    <svg viewBox="0 0 60 40" class="h-8 w-12 shrink-0 overflow-hidden rounded-md shadow-sm" role="img" aria-label="{{ __('Flag of the Democratic Republic of the Congo') }}">
        <rect width="60" height="40" fill="#00A3E0"/>
        <path d="M-5 37 62 1" stroke="#F7D618" stroke-width="9"/>
        <path d="M-5 34 62 -2" stroke="#CE1021" stroke-width="4.5"/>
        <path d="m14 4 2.4 5.2 5.7.7-4.2 3.9 1 5.6-4.9-2.8-4.9 2.8 1-5.6-4.2-3.9 5.7-.7z" fill="#F7D618"/>
    </svg>
    <span class="min-w-0 text-left">
        <span class="block text-[11px] font-bold uppercase tracking-[0.12em] text-sky-800">{{ __('Democratic Republic of the Congo') }}</span>
        @if ($location)
            <span class="mt-0.5 block truncate text-sm font-extrabold text-slate-950">
                {{ $location['is_near_city'] ? $location['city'] : __('Near :city', ['city' => $location['city']]) }}
            </span>
            <span class="block truncate text-xs font-medium text-slate-500">{{ $location['province'] }}</span>
        @elseif ($hasCoordinates)
            <span class="mt-0.5 block text-sm font-semibold text-slate-600">{{ __('Location outside the DRC') }}</span>
        @else
            <span class="mt-0.5 block text-sm font-semibold text-slate-600">{{ __('Detecting your city...') }}</span>
        @endif
    </span>
</div>
