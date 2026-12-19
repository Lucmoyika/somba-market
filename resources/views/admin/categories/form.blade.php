<div class="space-y-5">
    <div>
        <label for="name" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Nom') }}</label>
        <input id="name" name="name" value="{{ old('name', $category->name) }}" required maxlength="120" class="sombra-input mt-2" placeholder="{{ __('Ex. Alimentation') }}">
        @error('name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="description" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Description (facultative)') }}</label>
        <textarea id="description" name="description" rows="3" maxlength="2000" class="sombra-input mt-2" placeholder="{{ __('Décrivez cette catégorie') }}">{{ old('description', $category->description) }}</textarea>
        @error('description') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
    </div>

    <label class="flex items-center gap-3 text-sm font-medium text-slate-700 dark:text-slate-200">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->exists ? $category->is_active : true)) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
        {{ __('Catégorie active et visible dans le catalogue') }}
    </label>

    <label class="flex items-center gap-3 text-sm font-medium text-slate-700 dark:text-slate-200">
        <input type="hidden" name="is_store_category" value="0">
        <input type="checkbox" name="is_store_category" value="1" @checked(old('is_store_category', $category->is_store_category)) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
        {{ __('Business activity category') }}
    </label>

    <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-5 dark:border-slate-800">
        <button type="submit" class="sombra-btn-primary rounded-xl">{{ $submitLabel }}</button>
        <a href="{{ route('admin.categories.index') }}" class="sombra-btn-secondary rounded-xl">{{ __('Annuler') }}</a>
    </div>
</div>
