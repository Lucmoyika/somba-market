<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f97316">
        @include('components.pwa-head')
        <title>{{ $order->order_number }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body data-user-id="{{ auth()->id() }}" class="public-market min-h-screen bg-slate-50 text-slate-900 antialiased">
        @include('components.public-navigation')

        <main data-order-channel="{{ $order->id }}" class="mx-auto max-w-4xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <x-public-breadcrumbs :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('My orders'), 'url' => route('customer.orders.index')],
                ['label' => $order->order_number],
            ]" />
            <div class="mt-5 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-slate-500">{{ __('Order') }}</p>
                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-950">{{ $order->order_number }}</h1>
                    <p class="mt-2 text-sm text-slate-600">{{ __('Order from') }} {{ $order->store_name }} · {{ $order->created_at->format('Y-m-d H:i') }}</p>
                </div>
                <span class="rounded-full px-3 py-1.5 text-sm font-bold {{ $order->status === \App\Models\Order::STATUS_CANCELLED ? 'bg-slate-100 text-slate-600' : ($order->status === \App\Models\Order::STATUS_COMPLETED ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800') }}">{{ __(\Illuminate\Support\Str::headline($order->status)) }}</span>
            </div>

            @if (session('success'))
                <div role="status" class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
            @endif
            @error('order')
                <div role="alert" class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-800">{{ $message }}</div>
            @enderror
            @error('payment')
                <div role="alert" class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-800">{{ $message }}</div>
            @enderror

            <div class="mt-7 grid gap-5 md:grid-cols-[1fr_0.8fr]">
                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <h2 class="text-lg font-bold text-slate-950">{{ __('Items') }}</h2>
                    <a href="{{ route('customer.messages.order', $order) }}" class="mt-2 inline-flex text-sm font-bold text-orange-700 hover:text-orange-900">{{ __('Message the store') }} →</a>
                    <div class="mt-4 divide-y divide-slate-100">
                        @foreach ($order->items as $item)
                            <div class="flex justify-between gap-4 py-4 first:pt-0 last:pb-0">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ $item->product_name }}</p>
                                    <p class="mt-1 text-sm text-slate-500">{{ $item->quantity }} × {{ number_format((float) $item->unit_price, 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} {{ $order->currency }}</p>
                                    @if ($order->status === \App\Models\Order::STATUS_COMPLETED && $item->product_id)
                                        @php($existingReview = $reviews->get($item->product_id))
                                        <form method="POST" action="{{ route('customer.orders.products.reviews.store', [$order, $item->product_id]) }}" class="mt-3 max-w-lg space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-3">
                                            @csrf
                                            <label class="block text-xs font-bold text-slate-700">
                                                {{ __('Your rating') }}
                                                <select name="rating" required class="sombra-input mt-1 w-full rounded-lg">
                                                    <option value="">{{ __('Choose a rating') }}</option>
                                                    @for ($rating = 5; $rating >= 1; $rating--)
                                                        <option value="{{ $rating }}" @selected((int) old('rating', $existingReview?->rating) === $rating)>{{ $rating }} / 5</option>
                                                    @endfor
                                                </select>
                                            </label>
                                            <label class="block text-xs font-bold text-slate-700">
                                                {{ __('Review (optional)') }}
                                                <textarea name="body" rows="2" maxlength="2000" class="sombra-input mt-1 w-full rounded-lg">{{ old('body', $existingReview?->body) }}</textarea>
                                            </label>
                                            @error('rating')<p role="alert" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                                            @error('body')<p role="alert" class="text-xs text-rose-700">{{ $message }}</p>@enderror
                                            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-bold text-white transition hover:bg-orange-600">{{ $existingReview ? __('Update review') : __('Submit review') }}</button>
                                        </form>
                                    @endif
                                </div>
                                <p class="shrink-0 font-bold text-slate-900">{{ number_format((float) $item->line_total, 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} {{ $order->currency }}</p>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-5 space-y-2 border-t border-slate-100 pt-4 text-sm">
                        <p class="flex justify-between font-semibold text-slate-700"><span>{{ __('Subtotal') }}</span><span>{{ number_format((float) $order->subtotal, 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} {{ $order->currency }}</span></p>
                        <p class="flex justify-between text-lg font-extrabold text-slate-950"><span>{{ __('Total') }}</span><span>{{ number_format((float) $order->total, 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} {{ $order->currency }}</span></p>
                    </div>
                </section>

                <aside class="h-fit rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <h2 class="text-lg font-bold text-slate-950">{{ __('Delivery details') }}</h2>
                    <dl class="mt-4 space-y-4 text-sm">
                        <div><dt class="font-semibold text-slate-500">{{ __('Recipient name') }}</dt><dd class="mt-1 text-slate-900">{{ $order->customer_name }}</dd></div>
                        <div><dt class="font-semibold text-slate-500">{{ __('Phone number') }}</dt><dd class="mt-1 text-slate-900">{{ $order->customer_phone }}</dd></div>
                        <div><dt class="font-semibold text-slate-500">{{ __('Fulfillment') }}</dt><dd class="mt-1 text-slate-900">{{ $order->delivery_method === 'pickup' ? __('Store pickup') : __('Home delivery') }}</dd></div>
                        @if ($order->delivery_method === 'delivery')
                            <div><dt class="font-semibold text-slate-500">{{ __('Delivery address') }}</dt><dd class="mt-1 whitespace-pre-line text-slate-900">{{ $order->delivery_address }}</dd></div>
                            <div><dt class="font-semibold text-slate-500">{{ __('Delivery fee') }}</dt><dd class="mt-1 text-slate-900">{{ $order->delivery_fee === null ? __('To be confirmed by the seller') : number_format((float) $order->delivery_fee, 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',').' '.$order->currency }}</dd></div>
                        @endif
                        <div><dt class="font-semibold text-slate-500">{{ __('Payment method') }}</dt><dd class="mt-1 text-slate-900">{{ $order->payment_method === 'cinetpay' ? __('Mobile Money') : __('Cash on pickup or delivery') }}</dd></div>
                        @if ($order->latestPayment)
                            <div>
                                <dt class="font-semibold text-slate-500">{{ __('Mobile Money payment status') }}</dt>
                                <dd class="mt-1 text-slate-900">{{ __(match ($order->latestPayment->status) {
                                    'succeeded' => 'Payment confirmed',
                                    'failed' => 'Payment failed',
                                    'initializing' => 'Payment is being prepared',
                                    default => 'Payment pending',
                                }) }}</dd>
                            </div>
                        @endif
                    </dl>
                    @if (in_array($order->status, [
                        \App\Models\Order::STATUS_CONFIRMED,
                        \App\Models\Order::STATUS_PREPARING,
                        \App\Models\Order::STATUS_READY_FOR_PICKUP,
                    ], true)
                        && $order->delivery_fee !== null
                        && $order->latestPayment?->status !== \App\Models\Payment::STATUS_SUCCEEDED)
                        <form
                            method="POST"
                            action="{{ route('customer.orders.payments.store', $order) }}"
                            class="mt-6 space-y-3 border-t border-slate-100 pt-5"
                            data-confirmation
                            data-confirm-title="{{ __('Continue to CinetPay Sandbox') }}"
                            data-confirm-message="{{ __('This starts a CinetPay Sandbox payment; no real money is charged.') }}"
                            data-confirm-item="{{ $order->order_number }} · {{ $order->total }} {{ $order->currency }}"
                            data-confirm-label="{{ __('Continue to CinetPay Sandbox') }}"
                            data-confirm-variant="neutral"
                        >
                            @csrf
                            <p class="text-sm font-bold text-slate-900">{{ __('Pay with Mobile Money') }}</p>
                            <p class="text-xs leading-5 text-amber-800">{{ __('Sandbox only. No real money will be charged.') }}</p>
                            <label class="block text-sm font-semibold text-slate-700">
                                {{ __('Mobile Money operator') }}
                                <select name="payment_method" required class="sombra-input mt-1 w-full rounded-lg">
                                    <option value="OM_CD" @selected(old('payment_method', 'OM_CD') === 'OM_CD')>{{ __('Orange Money') }}</option>
                                    <option value="AIRTEL_CD" @selected(old('payment_method') === 'AIRTEL_CD')>{{ __('Airtel Money') }}</option>
                                    <option value="MPESA_CD" @selected(old('payment_method') === 'MPESA_CD')>{{ __('Vodacom M-Pesa') }}</option>
                                </select>
                            </label>
                            <label class="block text-sm font-semibold text-slate-700">
                                {{ __('Mobile Money phone number') }}
                                <input name="payment_phone" type="tel" inputmode="tel" required pattern="\+243[0-9]{9}" placeholder="+243900000000" value="{{ old('payment_phone') }}" class="sombra-input mt-1 w-full rounded-lg">
                            </label>
                            @error('payment_method')<p role="alert" class="text-sm text-rose-700">{{ $message }}</p>@enderror
                            @error('payment_phone')<p role="alert" class="text-sm text-rose-700">{{ $message }}</p>@enderror
                            <button type="submit" class="sombra-btn-primary w-full justify-center rounded-xl">{{ __('Continue to CinetPay Sandbox') }}</button>
                        </form>
                    @endif
                    @if ($order->canBeCancelledByCustomer())
                        <form
                            method="POST"
                            action="{{ route('customer.orders.cancel', $order) }}"
                            class="mt-6 border-t border-slate-100 pt-5"
                            data-confirmation
                            data-confirm-title="{{ __('Cancel order') }}"
                            data-confirm-message="{{ __('Cancelling this order will return its reserved stock.') }}"
                            data-confirm-item="{{ $order->order_number }}"
                            data-confirm-label="{{ __('Cancel order') }}"
                        >
                            @csrf
                            <button type="submit" class="w-full rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm font-bold text-rose-700 transition hover:bg-rose-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500/40">{{ __('Cancel order') }}</button>
                        </form>
                    @endif
                    @if ($order->canBeConfirmedByCustomer())
                        <form
                            method="POST"
                            action="{{ route('customer.orders.received', $order) }}"
                            class="mt-3"
                            data-confirmation
                            data-confirm-title="{{ __('Confirm receipt') }}"
                            data-confirm-message="{{ __('Confirm receipt only after every item has arrived.') }}"
                            data-confirm-item="{{ $order->order_number }}"
                            data-confirm-label="{{ __('Confirm receipt') }}"
                            data-confirm-variant="neutral"
                        >
                            @csrf
                            <p class="mb-2 text-xs leading-5 text-slate-500">{{ __('Only confirm receipt after you have received every item in this store order.') }}</p>
                            <button type="submit" class="w-full rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/40">{{ __('Confirm receipt') }}</button>
                        </form>
                    @endif
                </aside>
            </div>
        </main>
    </body>
</html>
