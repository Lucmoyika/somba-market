<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f97316">
        @include('components.pwa-head')
        <title>{{ __('My account') }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="public-market min-h-screen bg-slate-50 text-slate-900 antialiased">
        @include('components.public-navigation')

        @php($unreadNotificationCount = auth()->user()->unreadNotifications()->count())
        <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
            <x-public-breadcrumbs :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('My account')],
            ]" />

            <section class="mt-6 rounded-3xl bg-slate-950 p-6 text-white sm:p-9">
                <p class="text-sm font-bold uppercase tracking-[0.18em] text-orange-300">{{ __('Customer space') }}</p>
                <div class="mt-3 flex flex-wrap items-end justify-between gap-5">
                    <div>
                        <h1 class="text-3xl font-extrabold tracking-tight">{{ __('Welcome, :name', ['name' => auth()->user()->name]) }}</h1>
                        <p class="mt-2 max-w-xl text-sm leading-6 text-slate-300">{{ __('Keep track of your orders and manage your account from one place.') }}</p>
                    </div>
                    <a href="{{ route('home') }}#boutique" class="inline-flex items-center gap-2 rounded-xl bg-orange-500 px-5 py-3 text-sm font-bold text-white transition hover:bg-orange-400">{{ __('Continue shopping') }} <span aria-hidden="true">→</span></a>
                </div>
            </section>

            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <a href="{{ route('customer.orders.index') }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-orange-200 hover:shadow-lg">
                    <p class="text-sm font-semibold text-slate-500">{{ __('All orders') }}</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-950">{{ number_format($orderCount) }}</p>
                    <span class="mt-3 inline-flex text-sm font-bold text-orange-700">{{ __('View your orders') }} →</span>
                </a>
                <a href="{{ route('customer.orders.index') }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-orange-200 hover:shadow-lg">
                    <p class="text-sm font-semibold text-slate-500">{{ __('Orders in progress') }}</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-950">{{ number_format($openOrderCount) }}</p>
                    <span class="mt-3 inline-flex text-sm font-bold text-orange-700">{{ __('Track an order') }} →</span>
                </a>
                @if (Route::has('profile.show'))
                    <a href="{{ route('profile.show') }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-orange-200 hover:shadow-lg">
                        <p class="text-sm font-semibold text-slate-500">{{ __('Account details') }}</p>
                        <p class="mt-2 text-lg font-extrabold text-slate-950">{{ __('Profile settings') }}</p>
                        <span class="mt-3 inline-flex text-sm font-bold text-orange-700">{{ __('Update your profile') }} →</span>
                    </a>
                @endif
            </div>
            <a href="{{ route('customer.service-bookings.index') }}" class="mt-4 inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-800 shadow-sm transition hover:border-orange-200 hover:text-orange-700">
                {{ __('My service requests') }} <span aria-hidden="true">→</span>
            </a>
            <a href="{{ route('customer.favorites.index') }}" class="ml-2 mt-4 inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-800 shadow-sm transition hover:border-orange-200 hover:text-orange-700">
                {{ __('My favorites') }} <span aria-hidden="true">→</span>
            </a>
            <a href="{{ route('customer.addresses.index') }}" class="ml-2 mt-4 inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-800 shadow-sm transition hover:border-orange-200 hover:text-orange-700">
                {{ __('Delivery addresses') }} <span aria-hidden="true">→</span>
            </a>
            <a href="{{ route('customer.notifications.index') }}" class="ml-2 mt-4 inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-800 shadow-sm transition hover:border-orange-200 hover:text-orange-700">
                <svg class="h-4 w-4 text-orange-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                {{ __('Notifications') }} @if ($unreadNotificationCount) <span class="rounded-full bg-orange-100 px-2 py-0.5 text-xs text-orange-800">{{ $unreadNotificationCount }}</span> @endif
            </a>
            <a href="{{ route('customer.messages.index') }}" class="ml-2 mt-4 inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-800 shadow-sm transition hover:border-orange-200 hover:text-orange-700">
                <svg class="h-4 w-4 text-orange-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.4 8.4 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.4 8.4 0 01-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 01-.9-3.8A8.5 8.5 0 018.7 3.9a8.4 8.4 0 013.8-.9h.5a8.5 8.5 0 018 8v.5Z"/></svg>
                {{ __('Messages') }} @if ($unreadNotificationCount) <span class="rounded-full bg-orange-100 px-2 py-0.5 text-xs text-orange-800">{{ $unreadNotificationCount }}</span> @endif
            </a>

            <section class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-orange-200 bg-orange-50 p-5 dark:border-orange-900/60 dark:bg-orange-950/30">
                <div>
                    <h2 class="font-extrabold text-slate-950 dark:text-white">{{ __('Sell on Somba Market') }}</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        @if ($vendor?->isActive())
                            {{ __('Your seller account is approved.') }}
                        @elseif ($vendor?->isPending())
                            {{ __('Your seller application is being reviewed.') }}
                        @elseif ($vendor?->isSuspended())
                            {{ __('Your seller account is suspended.') }}
                        @else
                            {{ __('Apply to sell your products to customers in your area.') }}
                        @endif
                    </p>
                </div>
                <a href="{{ route('customer.vendor-application.create') }}" class="sombra-btn-secondary rounded-xl px-4 py-2.5">{{ $vendor ? __('View application') : __('Apply to become a seller') }}</a>
            </section>

            <section class="mt-8 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-7">
                    <div>
                        <h2 class="text-xl font-extrabold text-slate-950">{{ __('Recent orders') }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ __('Your latest purchases from local stores.') }}</p>
                    </div>
                    <a href="{{ route('customer.orders.index') }}" class="text-sm font-bold text-orange-700 hover:text-orange-900">{{ __('View all orders') }} →</a>
                </div>

                @if ($recentOrders->isEmpty())
                    <div class="px-6 py-12 text-center">
                        <p class="font-bold text-slate-900">{{ __('You have no orders yet.') }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ __('Explore products from local stores and your orders will appear here.') }}</p>
                        <a href="{{ route('home') }}#boutique" class="sombra-btn-primary mt-5 inline-flex rounded-xl px-5 py-3">{{ __('Explore the shop') }}</a>
                    </div>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($recentOrders as $order)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-7">
                                <div>
                                    <p class="font-bold text-slate-900">{{ $order->order_number }}</p>
                                    <p class="mt-1 text-sm text-slate-500">{{ $order->store_name }} · {{ $order->created_at->format('Y-m-d H:i') }}</p>
                                </div>
                                <div class="flex items-center gap-4">
                                    <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-800">{{ __(\Illuminate\Support\Str::headline($order->status)) }}</span>
                                    <a href="{{ route('customer.orders.show', $order) }}" class="text-sm font-bold text-orange-700 hover:text-orange-900">{{ __('View order') }}</a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </main>
    </body>
</html>
