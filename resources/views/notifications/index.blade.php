<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f97316">
        @include('components.pwa-head')
        <title>{{ __('Notifications') }} — {{ config('app.name', 'Somba Market') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="public-market min-h-screen bg-slate-50 text-slate-900 antialiased">
        @include('components.public-navigation')
        <main class="mx-auto max-w-4xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
            <x-public-breadcrumbs :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('My account'), 'url' => auth()->user()->hasRole('vendor') ? route('vendor.dashboard') : route('customer.dashboard')],
                ['label' => __('Notifications')],
            ]" />
            <h1 class="mt-6 text-3xl font-extrabold tracking-tight text-slate-950">{{ __('Notifications') }}</h1>
            <p class="mt-2 text-slate-600">{{ __('Updates about conversations on your orders and service requests.') }}</p>

            @if ($notifications->isEmpty())
                <p class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600">{{ __('You have no notifications yet.') }}</p>
            @else
                <ul class="mt-6 divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    @foreach ($notifications as $notification)
                        <li class="flex flex-wrap items-center justify-between gap-4 p-4 {{ $notification->read_at ? 'bg-white' : 'bg-orange-50/60' }}">
                            <div>
                                <p class="font-bold text-slate-900">{{ __('New message from :name', ['name' => $notification->data['sender_name'] ?? __('Marketplace')]) }}</p>
                                <time datetime="{{ $notification->created_at->toAtomString() }}" class="mt-1 block text-xs text-slate-500">{{ $notification->created_at->format('Y-m-d H:i') }}</time>
                            </div>
                            @if (is_string($notification->data['url'] ?? null))
                                <form method="POST" action="{{ route(auth()->user()->hasRole('vendor') ? 'vendor.notifications.read' : 'customer.notifications.read', $notification->id) }}">
                                    @csrf
                                    <button type="submit" class="rounded-xl bg-slate-950 px-4 py-2 text-sm font-bold text-white transition hover:bg-orange-600">{{ __('Open conversation') }}</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <div class="mt-5">{{ $notifications->links() }}</div>
            @endif
        </main>
    </body>
</html>
