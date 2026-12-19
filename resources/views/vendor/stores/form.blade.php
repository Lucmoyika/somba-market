<div class="space-y-5">
    <div>
        <label for="name" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Store name') }}</label>
        <input id="name" name="name" value="{{ old('name', $store->name) }}" required maxlength="255" class="sombra-input mt-2">
        @error('name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="category_id" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Business category') }}</label>
        <select id="category_id" name="category_id" required class="sombra-input mt-2">
            <option value="">{{ __('Select a business category') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $store->category_id) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        @error('category_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        @if ($categories->isEmpty())
            <p class="mt-1 text-sm text-amber-700">{{ __('Business categories are not configured yet. Contact the marketplace team.') }}</p>
        @endif
    </div>
    <div>
        <label for="description" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Description') }}</label>
        <textarea id="description" name="description" rows="4" maxlength="2000" class="sombra-input mt-2">{{ old('description', $store->description) }}</textarea>
        @error('description') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
    </div>
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="phone" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Phone') }}</label>
            <input id="phone" name="phone" value="{{ old('phone', $store->phone) }}" maxlength="30" class="sombra-input mt-2">
            @error('phone') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="email" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email', $store->email) }}" maxlength="255" class="sombra-input mt-2">
            @error('email') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="city" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('City') }}</label>
            <input id="city" name="city" value="{{ old('city', $store->city) }}" required maxlength="120" class="sombra-input mt-2">
            @error('city') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="province" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Province') }}</label>
            <input id="province" name="province" value="{{ old('province', $store->province) }}" required maxlength="120" class="sombra-input mt-2">
            @error('province') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="commune" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Commune') }}</label>
            <input id="commune" name="commune" value="{{ old('commune', $store->commune) }}" required maxlength="120" class="sombra-input mt-2">
            @error('commune') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="neighborhood" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Neighborhood') }}</label>
            <input id="neighborhood" name="neighborhood" value="{{ old('neighborhood', $store->neighborhood) }}" required maxlength="120" class="sombra-input mt-2">
            @error('neighborhood') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
    </div>
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="avenue" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Avenue (optional)') }}</label>
            <input id="avenue" name="avenue" value="{{ old('avenue', $store->avenue) }}" maxlength="160" class="sombra-input mt-2">
            @error('avenue') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="parcel_number" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Parcel number (optional)') }}</label>
            <input id="parcel_number" name="parcel_number" value="{{ old('parcel_number', $store->parcel_number) }}" maxlength="80" class="sombra-input mt-2">
            @error('parcel_number') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2">
            <label for="landmark" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Nearby landmark (optional)') }}</label>
            <input id="landmark" name="landmark" value="{{ old('landmark', $store->landmark) }}" maxlength="255" class="sombra-input mt-2">
            @error('landmark') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
    </div>
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="latitude" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Latitude') }}</label>
            <input id="latitude" type="number" name="latitude" value="{{ old('latitude', $store->latitude) }}" min="-90" max="90" step="any" class="sombra-input mt-2">
            @error('latitude') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="longitude" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Longitude') }}</label>
            <input id="longitude" type="number" name="longitude" value="{{ old('longitude', $store->longitude) }}" min="-180" max="180" step="any" class="sombra-input mt-2">
            @error('longitude') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
        <p class="text-sm text-slate-500 dark:text-slate-400 sm:col-span-2">{{ __('Coordinates help customers find nearby stores. Leave them blank if they are not available.') }}</p>
    </div>
    <div>
        <label for="address" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Address') }}</label>
        <textarea id="address" name="address" rows="2" maxlength="1000" class="sombra-input mt-2">{{ old('address', $store->address) }}</textarea>
        @error('address') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
    </div>
    <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-5 dark:border-slate-800">
        <button type="submit" class="sombra-btn-primary rounded-xl">{{ $submitLabel }}</button>
        <a href="{{ route('vendor.stores.index') }}" class="sombra-btn-secondary rounded-xl">{{ __('Cancel') }}</a>
    </div>
</div>
