@props(['product', 'favoritesOnly' => false])

<article
    @if ($favoritesOnly)
        x-show="isFavorite(@js($product['slug']))"
    @else
        x-show="matches(@js($product))"
    @endif
    class="group overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:border-orange-200 hover:shadow-xl hover:shadow-slate-900/10"
>
    <div class="relative overflow-hidden bg-slate-100">
        <img
            src="{{ $product['image'] }}"
            alt="{{ $product['alt'] }}"
            loading="lazy"
            class="h-56 w-full object-cover transition duration-500 group-hover:scale-105"
        >
        <span class="absolute left-3 top-3 rounded-full bg-white/95 px-3 py-1.5 text-xs font-bold text-slate-900 shadow-sm">{{ $product['is_demo'] ? __('Demo') : ($product['stock'] > 0 ? __('In stock') : __('Out of stock')) }}</span>
        <span class="absolute right-3 top-3 rounded-full bg-white/90 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ $product['category'] }}</span>
        @if ($product['is_featured'] ?? false)
            <span class="absolute bottom-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-orange-600 px-3 py-1.5 text-xs font-bold text-white shadow-lg">
                <svg class="h-3.5 w-3.5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 2 2.9 6 6.6.9-4.8 4.7 1.1 6.6-5.8-3.1-5.8 3.1 1.1-6.6-4.8-4.7L9.1 8z"/></svg>
                {{ __('Featured') }}
            </span>
        @endif
        <div class="catalog-card-actions absolute inset-x-3 top-12 flex justify-end gap-2 opacity-100 transition duration-300 sm:translate-y-2 sm:opacity-0 sm:group-hover:translate-y-0 sm:group-hover:opacity-100 sm:group-focus-within:translate-y-0 sm:group-focus-within:opacity-100">
            @if ($product['is_demo'])
                <button type="button" disabled aria-label="{{ __('Demo preview only.') }}" title="{{ __('Demo preview only.') }}" class="flex h-10 w-10 cursor-not-allowed items-center justify-center rounded-full bg-white/80 text-slate-400 shadow-lg">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                </button>
            @else
                <a href="{{ route('products.show', $product['slug']) }}" aria-label="{{ __('View product') }}: {{ $product['name'] }}" title="{{ __('View product') }}" class="flex h-10 w-10 items-center justify-center rounded-full bg-white text-slate-900 shadow-lg transition duration-200 hover:scale-110 hover:bg-orange-500 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                </a>
            @endif
            <button
                type="button"
                x-on:click.stop="toggleFavorite(@js($product['slug']))"
                x-bind:aria-label="isFavorite(@js($product['slug'])) ? @js(__('Remove from favorites')) : @js(__('Add to favorites'))"
                x-bind:aria-pressed="isFavorite(@js($product['slug']))"
                x-bind:title="isFavorite(@js($product['slug'])) ? @js(__('Remove from favorites')) : @js(__('Add to favorites'))"
                x-bind:class="isFavorite(@js($product['slug'])) ? 'bg-orange-500 text-white' : 'bg-white text-slate-900 hover:bg-orange-500 hover:text-white'"
                class="flex h-10 w-10 items-center justify-center rounded-full shadow-lg transition duration-200 hover:scale-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.8 8.7c0 5.2-8.8 10.1-8.8 10.1S3.2 13.9 3.2 8.7a4.5 4.5 0 018.8-1.2 4.5 4.5 0 018.8 1.2Z"/></svg>
            </button>
        </div>
    </div>
    <div class="p-4">
        <p class="text-xs font-medium text-slate-500">
            @if (!($product['is_demo'] ?? false) && !empty($product['store_slug']))
                <a href="{{ route('stores.show', $product['store_slug']) }}" class="transition hover:text-orange-700">{{ $product['vendor'] }}</a>
            @else
                {{ $product['vendor'] }}
            @endif
            {{ !empty($product['city']) ? ' · '.$product['city'] : '' }}
        </p>
        @if (isset($product['distance_km']))
            <p class="mt-1 text-xs font-semibold text-emerald-700">{{ number_format($product['distance_km'], 1, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} {{ __('km away') }}</p>
        @endif
        <h3 class="mt-1 truncate font-bold text-slate-900">{{ $product['name'] }}</h3>
        <div class="mt-4 flex items-center justify-between gap-3">
            <p class="font-extrabold text-slate-950">{{ number_format($product['price'], 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} <span class="text-sm font-semibold text-slate-500">{{ $product['currency'] }}</span></p>
            @if ($product['is_demo'])
                <span class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-500">{{ __('Sample') }}</span>
            @endif
        </div>
        @if ($product['stock'] > 0)
            @if ($product['is_demo'])
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <button type="button" disabled title="{{ __('Demo products cannot be purchased.') }}" class="inline-flex cursor-not-allowed items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-100 px-2.5 py-2.5 text-xs font-bold text-slate-500">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.4 12.2a2 2 0 002 1.6h8.8a2 2 0 002-1.6L22 8H6"/><path stroke-linecap="round" d="M12 10v6m-3-3h6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                        {{ __('Add to cart') }}
                    </button>
                    <button type="button" disabled title="{{ __('Demo products cannot be purchased.') }}" class="inline-flex cursor-not-allowed items-center justify-center gap-1.5 rounded-xl bg-slate-300 px-2.5 py-2.5 text-xs font-bold text-slate-600">{{ __('Buy now') }}</button>
                </div>
                <p class="mt-2 text-center text-xs text-slate-500">{{ __('Demo products cannot be purchased.') }}</p>
            @else
                <form method="POST" action="{{ route('cart.items.store', $product['id']) }}" class="mt-4 grid grid-cols-2 gap-2">
                    @csrf
                    <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-orange-200 bg-orange-50 px-2.5 py-2.5 text-xs font-bold text-orange-800 transition hover:border-orange-500 hover:bg-orange-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/50">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.4 12.2a2 2 0 002 1.6h8.8a2 2 0 002-1.6L22 8H6"/><path stroke-linecap="round" d="M12 10v6m-3-3h6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                        {{ __('Add to cart') }}
                    </button>
                    <button type="submit" name="buy_now" value="1" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-orange-600 px-2.5 py-2.5 text-xs font-bold text-white transition hover:bg-orange-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/50">{{ __('Buy now') }}</button>
                </form>
            @endif
        @else
            <p class="mt-4 rounded-xl bg-slate-100 px-3 py-2 text-center text-xs font-semibold text-slate-500">{{ __('Out of stock') }}</p>
        @endif
    </div>
</article>
