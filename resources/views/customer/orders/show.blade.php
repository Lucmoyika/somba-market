<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#4f46e5">
        <title>{{ $order->order_number }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
        <header class="border-b border-slate-100 bg-white">
            <nav class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8" aria-label="{{ __('Main navigation') }}">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 font-extrabold text-white">S</span>
                    <span class="font-extrabold text-slate-950">{{ config('app.name', 'Somba Market') }}</span>
                </a>
                <a href="{{ route('customer.orders.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">{{ __('My orders') }}</a>
            </nav>
        </header>

        <main class="mx-auto max-w-4xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <a href="{{ route('customer.orders.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">← {{ __('Back to my orders') }}</a>
            <div class="mt-5 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-slate-500">{{ __('Order') }}</p>
                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-950">{{ $order->order_number }}</h1>
                    <p class="mt-2 text-sm text-slate-600">{{ __('Order from') }} {{ $order->store_name }} · {{ $order->created_at->format('Y-m-d H:i') }}</p>
                </div>
                <span class="rounded-full px-3 py-1.5 text-sm font-bold {{ $order->status === \App\Models\Order::STATUS_CANCELLED ? 'bg-slate-100 text-slate-600' : 'bg-amber-100 text-amber-800' }}">{{ __(\Illuminate\Support\Str::headline($order->status)) }}</span>
            </div>

            @if (session('success'))
                <div role="status" class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
            @endif
            @error('order')
                <div role="alert" class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-800">{{ $message }}</div>
            @enderror

            <div class="mt-7 grid gap-5 md:grid-cols-[1fr_0.8fr]">
                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <h2 class="text-lg font-bold text-slate-950">{{ __('Items') }}</h2>
                    <div class="mt-4 divide-y divide-slate-100">
                        @foreach ($order->items as $item)
                            <div class="flex justify-between gap-4 py-4 first:pt-0 last:pb-0">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ $item->product_name }}</p>
                                    <p class="mt-1 text-sm text-slate-500">{{ $item->quantity }} × {{ number_format((float) $item->unit_price, 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} {{ $order->currency }}</p>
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
                        <div><dt class="font-semibold text-slate-500">{{ __('Delivery address') }}</dt><dd class="mt-1 whitespace-pre-line text-slate-900">{{ $order->delivery_address }}</dd></div>
                    </dl>
                    @if ($order->canBeCancelledByCustomer())
                        <form method="POST" action="{{ route('customer.orders.cancel', $order) }}" class="mt-6 border-t border-slate-100 pt-5">
                            @csrf
                            <button type="submit" class="w-full rounded-xl border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50">{{ __('Cancel order') }}</button>
                        </form>
                    @endif
                </aside>
            </div>
        </main>
    </body>
</html>
