@props(['items'])

<nav aria-label="{{ __('Breadcrumb') }}" class="mb-5">
    <ol class="flex flex-wrap items-center gap-2 text-sm text-slate-500">
        @foreach ($items as $item)
            @if (! $loop->last && ! empty($item['url']))
                <li><a href="{{ $item['url'] }}" class="font-semibold transition hover:text-orange-700">{{ $item['label'] }}</a></li>
                <li aria-hidden="true" class="text-slate-300">/</li>
            @else
                <li aria-current="page" class="font-semibold text-slate-700">{{ $item['label'] }}</li>
            @endif
        @endforeach
    </ol>
</nav>
