<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-slate-800 dark:text-slate-200">{{ __('Platform settings') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('super-admin.settings.update') }}" class="space-y-6" data-confirmation data-confirm-title="{{ __('Save platform settings') }}" data-confirm-message="{{ __('This saves marketplace settings, including the commission rate used for new orders.') }}" data-confirm-item="{{ __('Commission rate (%)') }}: {{ $settings['commission_rate'] }}% → {{ old('commission_rate', $settings['commission_rate']) }}%" data-confirm-label="{{ __('Save platform settings') }}" data-confirm-variant="neutral">
                @csrf
                @method('PUT')

                <section class="space-y-5 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div>
                        <h1 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Platform identity and contacts') }}</h1>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('These details identify the marketplace and provide its public support contacts.') }}</p>
                    </div>

                    <div>
                        <label for="platform_name" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Platform name') }}</label>
                        <input id="platform_name" name="platform_name" value="{{ old('platform_name', $settings['platform_name']) }}" required maxlength="80" class="sombra-input mt-2 w-full rounded-xl">
                        @error('platform_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="support_email" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Support email') }}</label>
                            <input id="support_email" name="support_email" type="email" value="{{ old('support_email', $settings['support_email']) }}" maxlength="255" class="sombra-input mt-2 w-full rounded-xl">
                            @error('support_email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="support_phone" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Support phone') }}</label>
                            <input id="support_phone" name="support_phone" type="text" value="{{ old('support_phone', $settings['support_phone']) }}" maxlength="32" class="sombra-input mt-2 w-full rounded-xl">
                            @error('support_phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="support_address" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Support address') }}</label>
                        <input id="support_address" name="support_address" value="{{ old('support_address', $settings['support_address']) }}" maxlength="255" class="sombra-input mt-2 w-full rounded-xl">
                        @error('support_address') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </section>

                <section class="space-y-5 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Marketplace defaults') }}</h2>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('The default currency applies to products created after this change. Existing product prices are not converted.') }}</p>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="default_currency" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Default currency') }}</label>
                            <select id="default_currency" name="default_currency" required class="sombra-input mt-2 w-full rounded-xl">
                                @foreach ($currencies as $currency)
                                    <option value="{{ $currency }}" @selected(old('default_currency', $settings['default_currency']) === $currency)>{{ $currency }}</option>
                                @endforeach
                            </select>
                            @error('default_currency') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="commission_rate" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('Commission rate (%)') }}</label>
                            <input id="commission_rate" name="commission_rate" type="number" min="0" max="100" step="0.01" value="{{ old('commission_rate', $settings['commission_rate']) }}" required class="sombra-input mt-2 w-full rounded-xl">
                            @error('commission_rate') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <p class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-200">{{ __('The configured rate applies to item subtotals on new orders. Existing financial snapshots keep their original rate; delivery fees are excluded.') }}</p>
                </section>

                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">{{ __('Save platform settings') }}</button>
                    <a href="{{ route('super-admin.dashboard') }}" class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">{{ __('Cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
