<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f97316">
        @include('components.pwa-head')
        <title>{{ __('My orders') }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="public-market min-h-screen bg-slate-50 text-slate-900 antialiased">
        @include('components.public-navigation')

        <main class="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <x-public-breadcrumbs :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('My orders')],
            ]" />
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

            @if ($placedOrders->isNotEmpty())
                <section aria-labelledby="order-confirmation-title" class="mb-6 rounded-3xl border border-emerald-200 bg-emerald-50 p-5 sm:p-6">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 12 4 4L19 6"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 id="order-confirmation-title" class="text-lg font-extrabold text-emerald-950">{{ __('Order received') }}</h2>
                            <p class="mt-1 text-sm leading-6 text-emerald-900">{{ __('Your orders are confirmed. Each store will follow up about payment and delivery.') }}</p>
                            <ul class="mt-4 divide-y divide-emerald-200 rounded-xl border border-emerald-200 bg-white">
                                @foreach ($placedOrders as $placedOrder)
                                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                                        <span class="min-w-0">
                                            <span class="block font-bold text-slate-900">{{ $placedOrder->order_number }}</span>
                                            <span class="mt-0.5 block text-sm text-slate-600">{{ $placedOrder->store_name }}</span>
                                        </span>
                                        <a href="{{ route('customer.orders.show', $placedOrder) }}" class="shrink-0 rounded-lg bg-orange-50 px-3 py-2 text-sm font-bold text-orange-800 transition hover:bg-orange-600 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/40">{{ __('View order') }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </section>
            @endif

            @if ($orders->isEmpty())
                <section class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                    <h2 class="text-xl font-bold text-slate-900">{{ __('You have no orders yet.') }}</h2>
                    <p class="mt-2 text-slate-600">{{ __('Your orders from local stores will appear here.') }}</p>
                    <a href="{{ route('home') }}#boutique" class="sombra-btn-primary mt-6 inline-flex rounded-xl px-5 py-3">{{ __('Explore the shop') }}</a>
                </section>
            @else
                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="divide-y divide-slate-100 sm:hidden">
                        @foreach ($orders as $order)
                            <article class="p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <h2 class="truncate font-bold text-slate-950">{{ $order->order_number }}</h2>
                                        <p class="mt-1 truncate text-sm text-slate-600">{{ $order->store_name }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold {{ $order->status === \App\Models\Order::STATUS_CANCELLED ? 'bg-slate-100 text-slate-600' : 'bg-amber-100 text-amber-800' }}">{{ __(\Illuminate\Support\Str::headline($order->status)) }}</span>
                                </div>
                                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-sm">
                                    <time datetime="{{ $order->created_at->toIso8601String() }}" class="text-slate-500">{{ $order->created_at->format('Y-m-d H:i') }}</time>
                                    <span class="font-extrabold text-slate-900">{{ number_format((float) $order->total, 2, app()->getLocale() === 'fr' ? ',' : '.', app()->getLocale() === 'fr' ? ' ' : ',') }} {{ $order->currency }}</span>
                                </div>
                                <a href="{{ route('customer.orders.show', $order) }}" class="mt-4 inline-flex w-full justify-center rounded-xl bg-orange-50 px-4 py-2.5 text-sm font-bold text-orange-800 transition hover:bg-orange-600 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/40">{{ __('View order') }}</a>
                            </article>
                        @endforeach
                    </div>
                    <div class="hidden overflow-x-auto sm:block">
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
                                        <td class="whitespace-nowrap px-5 py-4 text-right text-sm"><a href="{{ route('customer.orders.show', $order) }}" class="inline-flex rounded-lg bg-orange-50 px-3 py-2 font-bold text-orange-700 transition hover:bg-orange-600 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-500/40">{{ __('View order') }}</a></td>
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
