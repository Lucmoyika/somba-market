<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">{{ __('Delivery workspace') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('My delivery queue') }}</h1>
        </div>
    </x-slot>

    <main class="mx-auto max-w-7xl space-y-4 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
        @endif
        @error('order')
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-800">{{ $message }}</div>
        @enderror

        @forelse ($orders as $order)
            <article data-order-channel="{{ $order->id }}" class="sombra-card p-5 sm:p-7">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-extrabold">{{ $order->order_number }} · {{ $order->store?->name }}</h2>
                        <p class="mt-1 text-sm text-slate-600">{{ $order->customer_name }} · {{ $order->customer_phone }}</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $order->delivery_address }}</p>
                    </div>
                    <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-800">{{ __(match ($order->status) {
                        'ready_for_pickup' => 'Ready for pickup',
                        'out_for_delivery' => 'Out for delivery',
                        default => \Illuminate\Support\Str::headline($order->status),
                    }) }}</span>
                </div>
                <ul class="mt-4 divide-y divide-slate-100">
                    @foreach ($order->items as $item)
                        <li class="py-2 text-sm">{{ $item->quantity }} × {{ $item->product_name }}</li>
                    @endforeach
                </ul>
                @if ($order->status === \App\Models\Order::STATUS_READY_FOR_PICKUP)
                    <form method="POST" action="{{ route('delivery.orders.status', $order) }}" class="mt-4" data-confirmation data-confirm-title="{{ __('Start delivery') }}" data-confirm-message="{{ __('This confirms you are taking responsibility for this delivery.') }}" data-confirm-item="{{ $order->order_number }} · {{ $order->store?->name }}" data-confirm-label="{{ __('Start delivery') }}" data-confirm-variant="neutral">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="out_for_delivery">
                        <button class="sombra-btn-primary rounded-xl">{{ __('Start delivery') }}</button>
                    </form>
                @elseif ($order->status === \App\Models\Order::STATUS_OUT_FOR_DELIVERY)
                    <form method="POST" action="{{ route('delivery.orders.status', $order) }}" class="mt-4" data-confirmation data-confirm-title="{{ __('Mark delivered') }}" data-confirm-message="{{ __('Mark this delivery complete only after handing over the order.') }}" data-confirm-item="{{ $order->order_number }}" data-confirm-label="{{ __('Mark delivered') }}" data-confirm-variant="neutral">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="delivered">
                        <button class="sombra-btn-primary rounded-xl">{{ __('Mark delivered') }}</button>
                    </form>
                @endif
            </article>
        @empty
            <section class="sombra-card p-8 text-center">
                <h2 class="font-bold">{{ __('No deliveries are assigned to you.') }}</h2>
            </section>
        @endforelse

        <x-pagination :paginator="$orders" />
    </main>
</x-app-layout>
