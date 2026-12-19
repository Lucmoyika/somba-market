<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">{{ __('Vendor workspace') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Store orders') }}</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ __('Confirm orders, set delivery fees, prepare items, and assign delivery people.') }}</p>
        </div>
    </x-slot>

    <main class="mx-auto max-w-7xl space-y-5 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
        @endif
        @error('order')
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-800">{{ $message }}</div>
        @enderror
        @error('delivery_fee')
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-800">{{ $message }}</div>
        @enderror

        @forelse ($orders as $order)
            <article data-order-channel="{{ $order->id }}" class="sombra-card p-5 sm:p-7">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-950 dark:text-white">{{ $order->order_number }}</h2>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ $order->store_name }} · {{ $order->created_at->format('Y-m-d H:i') }}</p>
                    </div>
                    <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-800">{{ __(match ($order->status) {
                        'ready_for_pickup' => 'Ready for pickup',
                        'out_for_delivery' => 'Out for delivery',
                        default => \Illuminate\Support\Str::headline($order->status),
                    }) }}</span>
                </div>

                <div class="mt-5 grid gap-5 lg:grid-cols-[1fr_0.8fr]">
                    <div>
                        <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($order->items as $item)
                                <li class="flex justify-between gap-4 py-2 text-sm">
                                    <span>{{ $item->quantity }} × {{ $item->product_name }}</span>
                                    <span class="font-semibold">{{ number_format((float) $item->line_total, 2) }} {{ $order->currency }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <dl class="mt-4 grid gap-2 text-sm sm:grid-cols-2">
                            <div><dt class="font-semibold text-slate-500">{{ __('Customer') }}</dt><dd>{{ $order->customer_name }} · {{ $order->customer_phone }}</dd></div>
                            <div><dt class="font-semibold text-slate-500">{{ __('Fulfillment') }}</dt><dd>{{ $order->delivery_method === 'pickup' ? __('Store pickup') : __('Home delivery') }}</dd></div>
                            @if ($order->delivery_method === 'delivery')
                                <div class="sm:col-span-2"><dt class="font-semibold text-slate-500">{{ __('Delivery address') }}</dt><dd class="whitespace-pre-line">{{ $order->delivery_address }}</dd></div>
                            @endif
                            <div><dt class="font-semibold text-slate-500">{{ __('Subtotal') }}</dt><dd>{{ number_format((float) $order->subtotal, 2) }} {{ $order->currency }}</dd></div>
                            <div><dt class="font-semibold text-slate-500">{{ __('Total') }}</dt><dd class="font-bold">{{ number_format((float) $order->total, 2) }} {{ $order->currency }}</dd></div>
                        </dl>
                    </div>

                    <div class="space-y-4 rounded-2xl bg-slate-50 p-4 dark:bg-slate-900">
                        @if ($order->status === \App\Models\Order::STATUS_PENDING)
                            <form method="POST" action="{{ route('vendor.orders.status', $order) }}" class="space-y-3" data-confirmation data-confirm-title="{{ __('Confirm order') }}" data-confirm-message="{{ __('The order update will be sent to the customer.') }}" data-confirm-item="{{ $order->order_number }}" data-confirm-label="{{ __('Confirm order') }}" data-confirm-variant="neutral">
                                @csrf
                                @method('PATCH')
                                @if ($order->delivery_method === 'delivery')
                                    <label class="block text-sm font-semibold">
                                        {{ __('Delivery fee') }} ({{ $order->currency }})
                                        <input name="delivery_fee" type="number" min="0" step="0.01" required data-confirm-detail="{{ __('Delivery fee') }}" class="sombra-input mt-1 w-full rounded-lg" value="{{ old('delivery_fee') }}">
                                    </label>
                                @endif
                                <input type="hidden" name="status" value="confirmed">
                                <button class="sombra-btn-primary w-full justify-center rounded-xl">{{ __('Confirm order') }}</button>
                            </form>
                        @elseif ($order->status === \App\Models\Order::STATUS_CONFIRMED)
                            <form method="POST" action="{{ route('vendor.orders.status', $order) }}" data-confirmation data-confirm-title="{{ __('Start preparing') }}" data-confirm-message="{{ __('The order update will be sent to the customer.') }}" data-confirm-item="{{ $order->order_number }}" data-confirm-label="{{ __('Start preparing') }}" data-confirm-variant="neutral">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="preparing">
                                <button class="sombra-btn-primary w-full justify-center rounded-xl">{{ __('Start preparing') }}</button>
                            </form>
                        @elseif ($order->status === \App\Models\Order::STATUS_PREPARING)
                            <form method="POST" action="{{ route('vendor.orders.status', $order) }}" data-confirmation data-confirm-title="{{ __('Mark ready for pickup') }}" data-confirm-message="{{ __('The order update will be sent to the customer.') }}" data-confirm-item="{{ $order->order_number }}" data-confirm-label="{{ __('Mark ready for pickup') }}" data-confirm-variant="neutral">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="ready_for_pickup">
                                <button class="sombra-btn-primary w-full justify-center rounded-xl">{{ __('Mark ready for pickup') }}</button>
                            </form>
                        @endif

                        @if ($order->delivery_method === 'delivery'
                            && in_array($order->status, [
                                \App\Models\Order::STATUS_CONFIRMED,
                                \App\Models\Order::STATUS_PREPARING,
                                \App\Models\Order::STATUS_READY_FOR_PICKUP,
                            ], true))
                            <form method="POST" action="{{ route('vendor.orders.delivery-assignment', $order) }}" class="space-y-3 border-t border-slate-200 pt-4 dark:border-slate-700" data-confirmation data-confirm-title="{{ __('Save assignment') }}" data-confirm-message="{{ __('Changing the delivery assignment affects who handles this order.') }}" data-confirm-item="{{ $order->order_number }}" data-confirm-label="{{ __('Save assignment') }}" data-confirm-variant="neutral">
                                @csrf
                                @method('PATCH')
                                <label class="block text-sm font-semibold">
                                    {{ __('Assign delivery person') }}
                                    <select name="delivery_user_id" required data-confirm-detail="{{ __('Delivery person') }}" class="sombra-input mt-1 w-full rounded-lg">
                                        <option value="">{{ __('Choose a delivery person') }}</option>
                                        @foreach ($deliveryUsers as $deliveryUser)
                                            <option value="{{ $deliveryUser->id }}" @selected($order->assigned_delivery_user_id === $deliveryUser->id)>{{ $deliveryUser->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                @if ($deliveryUsers->isEmpty())
                                    <p class="text-xs text-amber-800">{{ __('No delivery accounts are available yet.') }}</p>
                                @else
                                    <button class="sombra-btn-secondary w-full justify-center rounded-xl">{{ __('Save assignment') }}</button>
                                @endif
                            </form>
                        @endif

                        @if ($order->assignedDeliveryUser)
                            <p class="text-sm text-slate-600 dark:text-slate-300">{{ __('Assigned to') }}: <strong>{{ $order->assignedDeliveryUser->name }}</strong></p>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <section class="sombra-card p-8 text-center">
                <h2 class="font-bold">{{ __('No orders yet.') }}</h2>
                <p class="mt-2 text-sm text-slate-500">{{ __('Customer orders for your stores will appear here.') }}</p>
            </section>
        @endforelse

        <x-pagination :paginator="$orders" />
    </main>
</x-app-layout>
