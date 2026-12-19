<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">{{ __('Delivery workspace') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Assigned deliveries') }}</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ __('Review your assigned deliveries and update their status.') }}</p>
        </div>
    </x-slot>

    <main class="mx-auto max-w-7xl space-y-4 px-4 py-8 sm:px-6 lg:px-8">
        @forelse ($orders as $order)
            <article class="sombra-card flex flex-wrap items-center justify-between gap-4 p-5">
                <div>
                    <h2 class="font-extrabold">{{ $order->order_number }}</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ $order->store?->name }} · {{ $order->customer?->name }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ __(match ($order->status) {
                        'ready_for_pickup' => 'Ready for pickup',
                        'out_for_delivery' => 'Out for delivery',
                        default => \Illuminate\Support\Str::headline($order->status),
                    }) }}</p>
                </div>
                <a href="{{ route('delivery.orders.index') }}" class="sombra-btn-secondary rounded-xl">{{ __('Open delivery queue') }}</a>
            </article>
        @empty
            <section class="sombra-card p-8 text-center">
                <h2 class="font-bold">{{ __('No deliveries are assigned to you.') }}</h2>
                <p class="mt-2 text-sm text-slate-500">{{ __('Your vendor will assign deliveries here when orders are ready.') }}</p>
            </section>
        @endforelse

        <a href="{{ route('delivery.orders.index') }}" class="sombra-btn-primary inline-flex rounded-xl">{{ __('View all assigned deliveries') }}</a>
    </main>
</x-app-layout>
