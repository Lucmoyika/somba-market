<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#4f46e5">
        <title>{{ __('My orders') }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
        <header class="border-b border-slate-100 bg-white">
            <nav class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8" aria-label="{{ __('Main navigation') }}">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 font-extrabold text-white">S</span>
                    <span class="font-extrabold text-slate-950">{{ config('app.name', 'Somba Market') }}</span>
                </a>
                <div class="flex items-center gap-4">
                    <a href="{{ route('cart.index') }}" class="text-sm font-semibold text-slate-700 hover:text-indigo-700">{{ __('Cart') }} ({{ array_sum(array_map('intval', session('cart', []))) }})</a>
                    <a href="{{ route('locale.switch', app()->getLocale() === 'fr' ? 'en' : 'fr') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600">{{ app()->getLocale() === 'fr' ? 'EN' : 'FR' }}</a>
                </div>
            </nav>
        </header>

        <main class="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-extrabold tracking-tight text-slate-950">{{ __('My orders') }}</h1>
                    <p class="mt-2 text-slate-600">{{ __('Track the orders you placed with local stores.') }}</p>
                </div>
                <a href="{{ route('home') }}#boutique" class="sombra-btn-primary rounded-xl px-4 py-2.5">{{ __('Explore the shop') }}</a>
            </div>

            @if (session('success'))
                <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
            @endif

            @if ($orders->isEmpty())
                <section class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                    <h2 class="text-xl font-bold text-slate-900">{{ __('You have no orders yet.') }}</h2>
                    <p class="mt-2 text-slate-600">{{ __('Your orders from local stores will appear here.') }}</p>
                    <a href="{{ route('home') }}#boutique" class="sombra-btn-primary mt-6 inline-flex rounded-xl px-5 py-3">{{ __('Explore the shop') }}</a>
                </section>
            @else
                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Order') }}</th>
                                    <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Store') }}</th>
                                    <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Date') }}</th>
                                    <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Status') }}</th>
                                    <th scope="col" class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Total') }}</th>
                                    <th scope="col" class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-500"><span class="sr-only">{{ __('Actions') }}</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($orders as $order)
                                    <tr>
                                        <td class="whitespace-nowrap px-5 py-4 text-sm font-bold text-slate-900">{{ $order->order_number }}</td>
                                        <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700">{{ $order->store_name }}</td>
                                        <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $order->created_at->format('Y-m-d H:i') }}</td>
                                        <td class="whitespace-nowrap px-5 py-4 text-sm">
                                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $order->status === \App\Models\Order::STATUS_CANCELLED ? 'bg-slate-100 text-slate-600' : 'bg-amber-100 text-amber-800' }}">{{ __(\Illuminate\Support\Str::headline($order->status)) }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-bold text-slate-900">{{ number_format((float) $order->total, 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} {{ $order->currency }}</td>
                                        <td class="whitespace-nowrap px-5 py-4 text-right text-sm"><a href="{{ route('customer.orders.show', $order) }}" class="font-semibold text-indigo-700 hover:text-indigo-900">{{ __('View order') }}</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="border-t border-slate-100 p-4"><x-pagination :paginator="$orders" /></div>
                </div>
            @endif
        </main>
    </body>
</html>
