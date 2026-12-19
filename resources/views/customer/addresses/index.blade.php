<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f97316">
        @include('components.pwa-head')
        <title>{{ __('Delivery addresses') }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="public-market min-h-screen bg-slate-50 text-slate-900 antialiased">
        @include('components.public-navigation')

        <main class="mx-auto max-w-5xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
            <x-public-breadcrumbs :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('My account'), 'url' => route('customer.dashboard')],
                ['label' => __('Delivery addresses')],
            ]" />

            <div class="mt-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="sombra-section-title">{{ __('Customer space') }}</p>
                    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Delivery addresses') }}</h1>
                    <p class="mt-2 text-slate-600">{{ __('Save trusted addresses to speed up your next checkout.') }}</p>
                </div>
                <a href="{{ route('customer.checkout.create') }}" class="sombra-btn-primary rounded-xl px-4 py-2.5">{{ __('Continue to checkout') }}</a>
            </div>

            @if (session('success'))
                <p role="status" class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ session('success') }}</p>
            @endif

            @if ($errors->any())
                <div role="alert" class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                    <p class="font-bold">{{ __('Please review the address details.') }}</p>
                    <ul class="mt-2 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($addresses->isNotEmpty())
                <section aria-label="{{ __('Saved addresses') }}" class="mt-6 grid gap-5 lg:grid-cols-2">
                    @foreach ($addresses as $address)
                        <article class="rounded-2xl border {{ $address->is_default ? 'border-orange-300 ring-1 ring-orange-200' : 'border-slate-200' }} bg-white p-5 shadow-sm">
                            <div class="mb-4 flex items-center justify-between gap-3">
                                <h2 class="text-lg font-extrabold text-slate-950">{{ $address->label }}</h2>
                                @if ($address->is_default)
                                    <span class="rounded-full bg-orange-50 px-3 py-1 text-xs font-bold text-orange-800">{{ __('Default') }}</span>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('customer.addresses.update', $address) }}" class="space-y-3" data-confirmation data-confirm-title="{{ __('Update delivery address') }}" data-confirm-message="{{ __('These changes affect the delivery details used for future orders.') }}" data-confirm-item="{{ $address->label }}" data-confirm-label="{{ __('Save changes') }}" data-confirm-variant="neutral">
                                @csrf
                                @method('PUT')
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <label class="text-sm font-semibold text-slate-700">
                                        {{ __('Address label') }}
                                        <input name="label" value="{{ $address->label }}" required maxlength="80" class="sombra-input mt-1 w-full rounded-xl">
                                    </label>
                                    <label class="text-sm font-semibold text-slate-700">
                                        {{ __('Recipient name') }}
                                        <input name="recipient_name" value="{{ $address->recipient_name }}" required maxlength="255" class="sombra-input mt-1 w-full rounded-xl">
                                    </label>
                                    <label class="text-sm font-semibold text-slate-700 sm:col-span-2">
                                        {{ __('Phone number') }}
                                        <input name="phone" type="tel" value="{{ $address->phone }}" required maxlength="40" class="sombra-input mt-1 w-full rounded-xl">
                                    </label>
                                    <label class="text-sm font-semibold text-slate-700 sm:col-span-2">
                                        {{ __('Street address') }}
                                        <textarea name="address" rows="2" required maxlength="2000" class="sombra-input mt-1 w-full rounded-xl">{{ $address->address }}</textarea>
                                    </label>
                                    <label class="text-sm font-semibold text-slate-700">
                                        {{ __('City') }}
                                        <input name="city" value="{{ $address->city }}" maxlength="120" class="sombra-input mt-1 w-full rounded-xl">
                                    </label>
                                    <label class="text-sm font-semibold text-slate-700">
                                        {{ __('Province') }}
                                        <input name="province" value="{{ $address->province }}" maxlength="120" class="sombra-input mt-1 w-full rounded-xl">
                                    </label>
                                    <label class="text-sm font-semibold text-slate-700 sm:col-span-2">
                                        {{ __('Delivery instructions') }}
                                        <textarea name="instructions" rows="2" maxlength="1000" class="sombra-input mt-1 w-full rounded-xl">{{ $address->instructions }}</textarea>
                                    </label>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700">
                                        <input type="checkbox" name="is_default" value="1" @checked($address->is_default) class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                                        {{ __('Make this my default address') }}
                                    </label>
                                    <button type="submit" class="sombra-btn-secondary rounded-xl px-4 py-2">{{ __('Save changes') }}</button>
                                </div>
                            </form>

                            <div class="mt-3 flex justify-end gap-3">
                                @unless ($address->is_default)
                                    <form method="POST" action="{{ route('customer.addresses.default', $address) }}" data-confirmation data-confirm-title="{{ __('Change default address') }}" data-confirm-message="{{ __('Future orders will use this address by default.') }}" data-confirm-item="{{ $address->label }}" data-confirm-label="{{ __('Make default') }}" data-confirm-variant="neutral">
                                        @csrf
                                        @method('PATCH')
                                        <button class="rounded-lg px-3 py-2 text-sm font-bold text-orange-800 transition hover:bg-orange-50">{{ __('Make default') }}</button>
                                    </form>
                                @endunless
                                <form
                                    method="POST"
                                    action="{{ route('customer.addresses.destroy', $address) }}"
                                    data-confirmation
                                    data-confirm-title="{{ __('Remove saved address') }}"
                                    data-confirm-message="{{ __('Remove this saved address?') }}"
                                    data-confirm-item="{{ $address->label }}"
                                    data-confirm-label="{{ __('Remove') }}"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button class="rounded-lg px-3 py-2 text-sm font-bold text-rose-700 transition hover:bg-rose-50">{{ __('Remove') }}</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </section>
            @else
                <p class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center text-slate-600">{{ __('You have no saved delivery addresses yet.') }}</p>
            @endif

            <section class="mt-8 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <h2 class="text-xl font-extrabold text-slate-950">{{ __('Add a delivery address') }}</h2>
                <form method="POST" action="{{ route('customer.addresses.store') }}" class="mt-5 space-y-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="text-sm font-semibold text-slate-700">
                            {{ __('Address label') }}
                            <input name="label" value="{{ old('label') }}" placeholder="{{ __('For example, Home') }}" required maxlength="80" class="sombra-input mt-1.5 w-full rounded-xl">
                        </label>
                        <label class="text-sm font-semibold text-slate-700">
                            {{ __('Recipient name') }}
                            <input name="recipient_name" value="{{ old('recipient_name', auth()->user()->name) }}" autocomplete="name" required maxlength="255" class="sombra-input mt-1.5 w-full rounded-xl">
                        </label>
                        <label class="text-sm font-semibold text-slate-700 sm:col-span-2">
                            {{ __('Phone number') }}
                            <input name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" required maxlength="40" class="sombra-input mt-1.5 w-full rounded-xl">
                        </label>
                        <label class="text-sm font-semibold text-slate-700 sm:col-span-2">
                            {{ __('Street address') }}
                            <textarea name="address" rows="2" required maxlength="2000" class="sombra-input mt-1.5 w-full rounded-xl">{{ old('address') }}</textarea>
                        </label>
                        <label class="text-sm font-semibold text-slate-700">
                            {{ __('City') }}
                            <input name="city" value="{{ old('city') }}" maxlength="120" class="sombra-input mt-1.5 w-full rounded-xl">
                        </label>
                        <label class="text-sm font-semibold text-slate-700">
                            {{ __('Province') }}
                            <input name="province" value="{{ old('province') }}" maxlength="120" class="sombra-input mt-1.5 w-full rounded-xl">
                        </label>
                        <label class="text-sm font-semibold text-slate-700 sm:col-span-2">
                            {{ __('Delivery instructions') }}
                            <textarea name="instructions" rows="2" maxlength="1000" class="sombra-input mt-1.5 w-full rounded-xl">{{ old('instructions') }}</textarea>
                        </label>
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700">
                        <input type="checkbox" name="is_default" value="1" @checked(old('is_default') || $addresses->isEmpty()) class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                        {{ __('Make this my default address') }}
                    </label>
                    <button type="submit" class="sombra-btn-primary w-full justify-center rounded-xl px-5 py-3 sm:w-auto">{{ __('Save address') }}</button>
                </form>
            </section>
        </main>
    </body>
</html>
