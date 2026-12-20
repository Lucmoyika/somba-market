<div
    x-data="storeLocationPicker"
    data-denied-message="{{ __('Location permission was denied. Allow it in your browser settings, then try again.') }}"
    data-unavailable-message="{{ __('Location could not be detected. You can continue without coordinates.') }}"
    data-success-message="{{ __('Location detected. Save the form to keep these coordinates.') }}"
    class="space-y-2"
>
    <input type="hidden" name="latitude" value="{{ old('latitude', $latitude) }}" x-ref="latitude">
    <input type="hidden" name="longitude" value="{{ old('longitude', $longitude) }}" x-ref="longitude">
    <button
        type="button"
        x-on:click="locate"
        x-bind:disabled="isLocating"
        class="sombra-btn-secondary inline-flex items-center gap-2 rounded-xl disabled:cursor-wait disabled:opacity-60"
    >
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.2 7-12a7 7 0 1 0-14 0c0 6.8 7 12 7 12Z" />
            <circle cx="12" cy="9" r="2.5" />
        </svg>
        <span x-text="isLocating ? @js(__('Finding your location...')) : @js(__('Use my current location'))">{{ __('Use my current location') }}</span>
    </button>
    <p x-cloak x-show="message" x-text="message" aria-live="polite" class="text-sm text-slate-600 dark:text-slate-400"></p>
    @error('latitude')
        <p class="text-sm text-rose-600">{{ $message }}</p>
    @enderror
    @error('longitude')
        <p class="text-sm text-rose-600">{{ $message }}</p>
    @enderror
</div>
