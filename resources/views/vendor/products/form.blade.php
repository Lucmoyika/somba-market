<div class="space-y-5">
    @unless ($editing)
        <div>
            <label for="store_id" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Store') }}</label>
            <select id="store_id" name="store_id" required class="sombra-input mt-2">
                <option value="">{{ __('Select a store') }}</option>
                @foreach ($stores as $store)
                    <option value="{{ $store->id }}" @selected(old('store_id') == $store->id)>{{ $store->name }}</option>
                @endforeach
            </select>
            @error('store_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
    @endunless
    <div>
        <label for="name" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Product name') }}</label>
        <input id="name" name="name" value="{{ old('name', $product->name) }}" required maxlength="255" class="sombra-input mt-2">
        @error('name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="category_id" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Category') }}</label>
        <select id="category_id" name="category_id" required class="sombra-input mt-2">
            <option value="">{{ __('Select a category') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        @error('category_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="description" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Description') }}</label>
        <textarea id="description" name="description" rows="4" maxlength="5000" class="sombra-input mt-2">{{ old('description', $product->description) }}</textarea>
        @error('description') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
    </div>
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="price" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Price (:currency)', ['currency' => $platformSettings['default_currency']]) }}</label>
            <input id="price" type="number" name="price" value="{{ old('price', $product->price) }}" required min="0" step="0.01" class="sombra-input mt-2">
            @error('price') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="stock" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Stock quantity') }}</label>
            <input id="stock" type="number" name="stock" value="{{ old('stock', $product->stock ?? 0) }}" required min="0" step="1" class="sombra-input mt-2">
            @error('stock') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>
    </div>
    <div>
        <label for="sku" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('SKU (optional)') }}</label>
        <input id="sku" name="sku" value="{{ old('sku', $product->sku) }}" maxlength="255" class="sombra-input mt-2">
        @error('sku') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="image_url" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Product image URL (optional)') }}</label>
        <input id="image_url" type="url" name="image_url" value="{{ old('image_url', $product->image_url) }}" maxlength="2048" class="sombra-input mt-2">
        @error('image_url') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
    </div>
    <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-5 dark:border-slate-800">
        <button type="submit" class="sombra-btn-primary rounded-xl" @disabled(! $editing && ($stores->isEmpty() || $categories->isEmpty()))>{{ $submitLabel }}</button>
        <a href="{{ route('vendor.products.index') }}" class="sombra-btn-secondary rounded-xl">{{ __('Cancel') }}</a>
    </div>
</div>
