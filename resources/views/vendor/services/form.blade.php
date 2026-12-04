<div class="space-y-5">
    @unless ($editing)
        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
            {{ __('Store') }}
            <select name="store_id" required class="sombra-input mt-2 w-full">
                <option value="">{{ __('Select a store') }}</option>
                @foreach ($stores as $store)
                    <option value="{{ $store->id }}" @selected(old('store_id') == $store->id)>{{ $store->name }}{{ $store->province ? ' · '.$store->province : '' }}</option>
                @endforeach
            </select>
            @error('store_id') <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
        </label>
    @endunless
    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
        {{ __('Service name') }}
        <input name="name" value="{{ old('name', $service->name) }}" required maxlength="255" class="sombra-input mt-2 w-full">
        @error('name') <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
    </label>
    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
        {{ __('Service category') }}
        <select name="category_id" required class="sombra-input mt-2 w-full">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $service->category_id) == $category->id)>{{ $category->parent ? __($category->parent->name) : '' }} — {{ __($category->name) }}</option>
            @endforeach
        </select>
        @error('category_id') <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
    </label>
    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
        {{ __('Description') }}
        <textarea name="description" rows="4" maxlength="5000" class="sombra-input mt-2 w-full">{{ old('description', $service->description) }}</textarea>
        @error('description') <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
    </label>
    <div class="grid gap-5 sm:grid-cols-2">
        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
            {{ __('Booking option') }}
            <select name="booking_mode" required class="sombra-input mt-2 w-full">
                <option value="quote" @selected(old('booking_mode', $service->booking_mode ?: 'quote') === 'quote')>{{ __('Request a quote') }}</option>
                <option value="direct" @selected(old('booking_mode', $service->booking_mode) === 'direct')>{{ __('Direct booking') }}</option>
                <option value="both" @selected(old('booking_mode', $service->booking_mode) === 'both')>{{ __('Quote or direct booking') }}</option>
            </select>
            @error('booking_mode') <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
        </label>
        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
            {{ __('Pricing type') }}
            <select name="pricing_type" required class="sombra-input mt-2 w-full">
                <option value="quote" @selected(old('pricing_type', $service->pricing_type ?: 'quote') === 'quote')>{{ __('Price by quote') }}</option>
                <option value="fixed" @selected(old('pricing_type', $service->pricing_type) === 'fixed')>{{ __('Fixed price') }}</option>
                <option value="starting_from" @selected(old('pricing_type', $service->pricing_type) === 'starting_from')>{{ __('Starting from') }}</option>
                <option value="hourly" @selected(old('pricing_type', $service->pricing_type) === 'hourly')>{{ __('Hourly rate') }}</option>
                <option value="daily" @selected(old('pricing_type', $service->pricing_type) === 'daily')>{{ __('Daily rate') }}</option>
            </select>
            @error('pricing_type') <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
        </label>
    </div>
    <div class="grid gap-5 sm:grid-cols-2">
        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
            {{ __('Price') }}
            <input type="number" name="price" value="{{ old('price', $service->price) }}" min="0" max="999999999" step="0.01" class="sombra-input mt-2 w-full">
            @error('price') <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
        </label>
        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
            {{ __('Currency') }}
            <select name="currency" required class="sombra-input mt-2 w-full">
                @foreach (['CDF', 'USD'] as $currency)
                    <option value="{{ $currency }}" @selected(old('currency', $service->currency ?: config('somba.platform.default_currency', 'CDF')) === $currency)>{{ $currency }}</option>
                @endforeach
            </select>
            @error('currency') <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
        </label>
    </div>
    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
        {{ __('Approximate duration in minutes') }}
        <input type="number" name="duration_minutes" value="{{ old('duration_minutes', $service->duration_minutes) }}" min="1" max="1440" class="sombra-input mt-2 w-full">
        @error('duration_minutes') <span class="mt-1 block text-sm text-rose-600">{{ $message }}</span> @enderror
    </label>
    <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-5 dark:border-slate-800">
        <button type="submit" class="sombra-btn-primary rounded-xl" @disabled((! $editing && $stores->isEmpty()) || $categories->isEmpty())>{{ __('Save service') }}</button>
        <a href="{{ route('vendor.services.index') }}" class="sombra-btn-secondary rounded-xl">{{ __('Cancel') }}</a>
    </div>
</div>
