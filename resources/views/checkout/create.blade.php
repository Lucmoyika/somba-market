<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f97316">
        @include('components.pwa-head')
        <title>{{ __('Delivery details') }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="public-market min-h-screen bg-slate-50 text-slate-900 antialiased">
        @include('components.public-navigation')

        <main class="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <x-public-breadcrumbs :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('Your cart'), 'url' => route('cart.index')],
                ['label' => __('Delivery details')],
            ]" />
            <div class="mb-8">
                <h1 class="text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Delivery details') }}</h1>
                <p class="mt-2 text-slate-600">{{ __('A separate order will be created for each store in your cart.') }}</p>
            </div>

            @error('cart')
                <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-800">{{ $message }}</div>
            @enderror

            <div class="grid gap-6 lg:grid-cols-[1fr_0.85fr]">
                <form
                    method="POST"
                    action="{{ route('customer.checkout.store') }}"
                    class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7"
                    data-confirmation
                    data-confirm-title="{{ __('Place orders') }}"
                    data-confirm-message="{{ __('This will place the displayed order(s) with the selected delivery details.') }}"
                    data-confirm-label="{{ __('Place orders') }}"
                    data-confirm-variant="neutral"
                >
                    @csrf
                    <h2 class="text-xl font-bold text-slate-950">{{ __('Where should we deliver?') }}</h2>
                    @php
                        $selectedAddress = $addresses->firstWhere('id', old('address_id')) ?? $addresses->firstWhere('is_default');
                    @endphp
                    <div
                        class="mt-5 space-y-4"
                        x-data="{
                            delivery: @js(old('delivery_method', 'delivery') === 'delivery'),
                            addresses: @js($addresses->map(fn ($address) => [
                                'id' => $address->id,
                                'recipient_name' => $address->recipient_name,
                                'phone' => $address->phone,
                                'address' => $address->formattedAddress(),
                            ])->values()),
                            applyAddress(id) {
                                const address = this.addresses.find(item => String(item.id) === String(id));
                                if (!address) return;
                                document.getElementById('customer_name').value = address.recipient_name;
                                document.getElementById('customer_phone').value = address.phone;
                                document.getElementById('delivery_address').value = address.address;
                            }
                        }"
                        x-on:change="
                            if ($event.target.name === 'delivery_method') delivery = $event.target.value === 'delivery';
                            if ($event.target.name === 'address_id') applyAddress($event.target.value);
                        "
                        x-on:input="
                            const savedAddressSelect = document.getElementById('address_id');
                            if (savedAddressSelect && ['customer_name', 'customer_phone', 'delivery_address'].includes($event.target.id)) savedAddressSelect.value = '';
                        "
                    >
                        <fieldset>
                            <legend class="mb-2 block text-sm font-semibold text-slate-700">{{ __('How would you like to receive your order?') }}</legend>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4">
                                    <input type="radio" name="delivery_method" value="delivery" @checked(old('delivery_method', 'delivery') === 'delivery') required class="mt-1 accent-orange-600">
                                    <span><span class="block font-semibold text-slate-900">{{ __('Home delivery') }}</span><span class="mt-1 block text-xs text-slate-500">{{ __('The seller will confirm the delivery fee before dispatch.') }}</span></span>
                                </label>
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4">
                                    <input type="radio" name="delivery_method" value="pickup" @checked(old('delivery_method') === 'pickup') required class="mt-1 accent-orange-600">
                                    <span><span class="block font-semibold text-slate-900">{{ __('Store pickup') }}</span><span class="mt-1 block text-xs text-slate-500">{{ __('Collect your order directly from the store.') }}</span></span>
                                </label>
                            </div>
                            @error('delivery_method')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                        </fieldset>
                        @if ($addresses->isNotEmpty())
                            <div>
                                <label for="address_id" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('Use a saved address') }}</label>
                                <select id="address_id" name="address_id" class="sombra-input w-full rounded-xl">
                                    <option value="">{{ __('Enter a new address') }}</option>
                                    @foreach ($addresses as $address)
                                        <option value="{{ $address->id }}" @selected((string) old('address_id', $selectedAddress?->id) === (string) $address->id)>
                                            {{ $address->label }} — {{ $address->address }}{{ $address->city ? ', '.$address->city : '' }}{{ $address->is_default ? ' ('.__('Default').')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <a href="{{ route('customer.addresses.index') }}" class="mt-2 inline-flex text-sm font-bold text-orange-700 hover:text-orange-900">{{ __('Manage saved addresses') }}</a>
                            </div>
                        @endif
                        <div>
                            <label for="customer_name" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('Recipient name') }}</label>
                            <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name', $selectedAddress?->recipient_name ?? auth()->user()->name) }}" autocomplete="name" required maxlength="255" class="sombra-input w-full rounded-xl">
                            @error('customer_name')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="customer_phone" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('Phone number') }}</label>
                            <input id="customer_phone" name="customer_phone" type="tel" value="{{ old('customer_phone', $selectedAddress?->phone) }}" autocomplete="tel" required maxlength="40" class="sombra-input w-full rounded-xl">
                            @error('customer_phone')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="delivery_address" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('Delivery address') }}</label>
                            <textarea id="delivery_address" name="delivery_address" rows="4" autocomplete="street-address" x-bind:required="delivery" x-bind:disabled="!delivery" maxlength="2000" class="sombra-input w-full rounded-xl disabled:bg-slate-100">{{ old('delivery_address', $selectedAddress?->formattedAddress()) }}</textarea>
                            @error('delivery_address')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <p class="mt-5 rounded-xl border border-orange-100 bg-orange-50 p-4 text-sm leading-6 text-orange-900">{{ __('Cash is paid when you collect or receive your order. Delivery fees are confirmed by the seller and are not included in the subtotal.') }}</p>
                    <button type="submit" class="sombra-btn-primary mt-6 w-full justify-center rounded-xl px-5 py-3">{{ __('Place orders') }}</button>
                </form>

                <aside class="h-fit rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <h2 class="text-xl font-bold text-slate-950">{{ __('Order summary') }}</h2>
                    <div class="mt-5 space-y-5">
                        @foreach ($groups as $group)
                            @php
                                $storeName = $group->first()['product']->store->name;
                                $currency = $group->first()['product']->currency;
                            @endphp
                            <section class="border-b border-slate-100 pb-4 last:border-0 last:pb-0">
                                <h3 class="font-semibold text-slate-800">{{ $storeName }}</h3>
                                <ul class="mt-2 space-y-2 text-sm text-slate-600">
                                    @foreach ($group as $item)
                                        <li class="flex items-start justify-between gap-4">
                                            <span class="min-w-0">
                                                <span class="block font-medium text-slate-800">{{ $item['quantity'] }} × {{ $item['product']->name }}</span>
                                                <span class="mt-1 block text-xs text-slate-500">{{ __('Unit price') }}: {{ number_format((float) $item['product']->price, 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} {{ $currency }}</span>
                                            </span>
                                            <span class="shrink-0 pt-0.5 text-right font-semibold text-slate-800">{{ number_format((float) $item['line_total'], 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} {{ $currency }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                <p class="mt-3 flex justify-between border-t border-slate-100 pt-3 text-sm font-bold text-slate-900">
                                    <span>{{ __('Subtotal') }}</span>
                                    <span>{{ number_format((float) \App\Support\Money::sum($group->pluck('line_total')->all()), 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} {{ $currency }}</span>
                                </p>
                            </section>
                        @endforeach
                    </div>
                </aside>
            </div>
        </main>
    </body>
</html>
