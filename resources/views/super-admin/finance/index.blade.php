<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-slate-800 dark:text-slate-200">{{ __('Financial operations') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">{{ $errors->first() }}</div>
            @endif

            <section class="rounded-3xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-950 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100">
                {{ __('CinetPay is Sandbox-only and is used only to collect customer payments. Seller and delivery settlements and refunds are recorded manually; this screen never initiates a transfer.') }}
            </section>

            @foreach ($totals as $currency => $amounts)
                <section class="space-y-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h1 class="text-lg font-semibold text-slate-900 dark:text-white">{{ $currency }} — {{ __('verified payment balances') }}</h1>
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        @foreach ([
                            [__('Verified customer payments'), $amounts['client_payments']],
                            [__('Platform commission'), $amounts['platform_commission']],
                            [__('Seller balance due'), $amounts['seller_due']],
                            [__('Seller amount paid'), $amounts['seller_paid']],
                            [__('Pending manual settlements'), $amounts['pending_settlements']],
                            [__('Delivery balance due'), $amounts['delivery_due']],
                            [__('Delivery amounts paid'), $amounts['delivery_paid']],
                            [__('Pending driver settlements'), $amounts['pending_delivery_settlements']],
                        ] as [$label, $amount])
                            <div class="rounded-2xl border border-slate-200 p-4 dark:border-slate-700">
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $label }}</p>
                                <p class="mt-2 text-xl font-bold text-slate-900 dark:text-white">{{ $amount }} {{ $currency }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach

            @can('payments.manage')
                <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Record a manual seller settlement') }}</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('A pending record reserves the amount. Mark it paid only after the external manual payment is complete.') }}</p>
                    <form method="POST" action="{{ route('admin.finance.settlements.store') }}" class="mt-5 grid gap-4 md:grid-cols-4" data-confirmation data-confirm-title="{{ __('Save pending settlement') }}" data-confirm-message="{{ __('Record a pending settlement and reserve the amount. This does not transfer money.') }}" data-confirm-label="{{ __('Save pending settlement') }}" data-confirm-variant="neutral">
                        @csrf
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ __('Vendor') }}
                            <select name="vendor_id" required data-confirm-detail="{{ __('Vendor') }}" class="sombra-input mt-1 w-full rounded-xl">
                                <option value="">{{ __('Choose a vendor') }}</option>
                                @foreach ($vendors as $vendor)
                                    <option value="{{ $vendor->id }}">{{ $vendor->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ __('Amount') }}
                            <input name="amount" type="number" min="0.01" step="0.01" required data-confirm-detail="{{ __('Amount') }}" class="sombra-input mt-1 w-full rounded-xl">
                        </label>
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ __('Currency') }}
                            <select name="currency" required data-confirm-detail="{{ __('Currency') }}" class="sombra-input mt-1 w-full rounded-xl">
                                <option value="CDF">CDF</option><option value="USD">USD</option>
                            </select>
                        </label>
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ __('Planned settlement date') }}
                            <input name="settlement_date" type="date" value="{{ now()->toDateString() }}" required data-confirm-detail="{{ __('Planned settlement date') }}" class="sombra-input mt-1 w-full rounded-xl">
                        </label>
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ __('Manual payment method') }}
                            <input name="payment_method" maxlength="50" placeholder="{{ __('Cash, mobile money, bank transfer') }}" required data-confirm-detail="{{ __('Manual payment method') }}" class="sombra-input mt-1 w-full rounded-xl">
                        </label>
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ __('Unique reference') }}
                            <input name="reference" maxlength="120" required data-confirm-detail="{{ __('Unique reference') }}" class="sombra-input mt-1 w-full rounded-xl">
                        </label>
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-200 md:col-span-2">
                            {{ __('Note') }}
                            <input name="note" maxlength="2000" class="sombra-input mt-1 w-full rounded-xl">
                        </label>
                        <div class="md:col-span-4">
                            <button class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">{{ __('Save pending settlement') }}</button>
                        </div>
                    </form>
                </section>
            @endcan

            @can('payments.manage')
                <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Record a manual delivery settlement') }}</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('Delivery fees belong to the assigned delivery person and are settled separately from seller balances.') }}</p>
                    <form method="POST" action="{{ route('admin.finance.delivery-settlements.store') }}" class="mt-5 grid gap-4 md:grid-cols-4" data-confirmation data-confirm-title="{{ __('Save pending settlement') }}" data-confirm-message="{{ __('Record a pending settlement and reserve the amount. This does not transfer money.') }}" data-confirm-label="{{ __('Save pending settlement') }}" data-confirm-variant="neutral">
                        @csrf
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ __('Delivery person') }}
                            <select name="delivery_user_id" required data-confirm-detail="{{ __('Delivery person') }}" class="sombra-input mt-1 w-full rounded-xl">
                                <option value="">{{ __('Choose a delivery person') }}</option>
                                @foreach ($deliveryUsers as $deliveryUser)
                                    <option value="{{ $deliveryUser->id }}">{{ $deliveryUser->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ __('Amount') }}
                            <input name="amount" type="number" min="0.01" step="0.01" required data-confirm-detail="{{ __('Amount') }}" class="sombra-input mt-1 w-full rounded-xl">
                        </label>
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ __('Currency') }}
                            <select name="currency" required data-confirm-detail="{{ __('Currency') }}" class="sombra-input mt-1 w-full rounded-xl">
                                <option value="CDF">CDF</option><option value="USD">USD</option>
                            </select>
                        </label>
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ __('Planned settlement date') }}
                            <input name="settlement_date" type="date" value="{{ now()->toDateString() }}" required data-confirm-detail="{{ __('Planned settlement date') }}" class="sombra-input mt-1 w-full rounded-xl">
                        </label>
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ __('Manual payment method') }}
                            <input name="payment_method" maxlength="50" placeholder="{{ __('Cash, mobile money, bank transfer') }}" required data-confirm-detail="{{ __('Manual payment method') }}" class="sombra-input mt-1 w-full rounded-xl">
                        </label>
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ __('Unique reference') }}
                            <input name="reference" maxlength="120" required data-confirm-detail="{{ __('Unique reference') }}" class="sombra-input mt-1 w-full rounded-xl">
                        </label>
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-200 md:col-span-2">
                            {{ __('Note') }}
                            <input name="note" maxlength="2000" class="sombra-input mt-1 w-full rounded-xl">
                        </label>
                        <div class="md:col-span-4">
                            <button class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">{{ __('Save pending settlement') }}</button>
                        </div>
                    </form>
                </section>
            @endcan

            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Delivery balances by currency') }}</h2>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[700px] text-left text-sm">
                        <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2">{{ __('Delivery person') }}</th><th>CDF {{ __('due') }}</th><th>CDF {{ __('available') }}</th><th>USD {{ __('due') }}</th><th>USD {{ __('available') }}</th></tr></thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach ($deliveryUsers as $deliveryUser)
                                <tr><td class="py-3 font-medium">{{ $deliveryUser->name }}</td><td>{{ $deliveryUser->financial_balances['CDF']['due'] }}</td><td>{{ $deliveryUser->financial_balances['CDF']['available'] }}</td><td>{{ $deliveryUser->financial_balances['USD']['due'] }}</td><td>{{ $deliveryUser->financial_balances['USD']['available'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Seller balances by currency') }}</h2>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[700px] text-left text-sm">
                        <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2">{{ __('Vendor') }}</th><th>CDF {{ __('due') }}</th><th>CDF {{ __('available') }}</th><th>USD {{ __('due') }}</th><th>USD {{ __('available') }}</th></tr></thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach ($vendors as $vendor)
                                <tr><td class="py-3 font-medium">{{ $vendor->name }}</td><td>{{ $vendor->financial_balances['CDF']['due'] }}</td><td>{{ $vendor->financial_balances['CDF']['available'] }}</td><td>{{ $vendor->financial_balances['USD']['due'] }}</td><td>{{ $vendor->financial_balances['USD']['available'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Manual seller settlement history') }}</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($settlements as $settlement)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                            <div>
                                <p class="font-semibold">{{ $settlement->vendor->name }} · {{ $settlement->amount }} {{ $settlement->currency }}</p>
                                <p class="text-sm text-slate-500">{{ $settlement->payment_method }} · {{ $settlement->reference }} · {{ $settlement->settlement_date->toDateString() }}</p>
                                <p class="text-xs text-slate-500">{{ __('Status') }}: {{ __(ucfirst($settlement->status)) }} · {{ __('Recorded by') }} {{ $settlement->creator->name }} @if ($settlement->processed_at) · {{ __('Confirmed on') }} {{ $settlement->processed_at->toDateTimeString() }} · {{ $settlement->processor?->name }} @endif</p>
                            </div>
                            @if ($settlement->status === \App\Models\VendorSettlement::STATUS_PENDING)
                                @can('payments.manage')
                                    <div class="flex gap-2">
                                        @foreach (['paid' => __('Mark paid manually'), 'cancelled' => __('Cancel reservation')] as $status => $label)
                                            <form method="POST" action="{{ route('admin.finance.settlements.update', $settlement) }}" data-confirmation data-confirm-title="{{ $label }}" data-confirm-message="{{ $status === 'paid' ? __('Mark this settlement as paid only after the external manual payment is complete.') : __('Cancel this pending settlement reservation?') }}" data-confirm-item="{{ $settlement->vendor->name }} · {{ $settlement->amount }} {{ $settlement->currency }} · {{ $settlement->reference }}" data-confirm-label="{{ $label }}" data-confirm-variant="{{ $status === 'paid' ? 'neutral' : 'danger' }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="{{ $status }}">
                                                <button class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold dark:border-slate-600">{{ $label }}</button>
                                            </form>
                                        @endforeach
                                    </div>
                                @endcan
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('No seller settlements have been recorded.') }}</p>
                    @endforelse
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Validated delivery fees') }}</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($deliveryEarnings as $earning)
                        <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                            <p class="font-semibold">{{ $earning->deliveryUser->name }} · {{ $earning->amount }} {{ $earning->currency }}</p>
                            <p class="text-sm text-slate-500">{{ $earning->order->order_number }} · {{ __('Validated') }} {{ $earning->validated_at->toDateTimeString() }} · {{ __('Recorded by') }} {{ $earning->validator?->name ?? __('System') }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('No delivery fees have been validated yet.') }}</p>
                    @endforelse
                </div>
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Manual delivery settlement history') }}</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($deliverySettlements as $settlement)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                            <div>
                                <p class="font-semibold">{{ $settlement->deliveryUser->name }} · {{ $settlement->amount }} {{ $settlement->currency }}</p>
                                <p class="text-sm text-slate-500">{{ $settlement->payment_method }} · {{ $settlement->reference }} · {{ $settlement->settlement_date->toDateString() }}</p>
                                <p class="text-xs text-slate-500">{{ __('Status') }}: {{ __(ucfirst($settlement->status)) }} · {{ __('Recorded by') }} {{ $settlement->creator->name }} @if ($settlement->processed_at) · {{ __('Confirmed on') }} {{ $settlement->processed_at->toDateTimeString() }} · {{ $settlement->processor?->name }} @endif</p>
                            </div>
                            @if ($settlement->status === \App\Models\DeliverySettlement::STATUS_PENDING)
                                @can('payments.manage')
                                    <div class="flex gap-2">
                                        @foreach (['paid' => __('Mark paid manually'), 'cancelled' => __('Cancel reservation')] as $status => $label)
                                            <form method="POST" action="{{ route('admin.finance.delivery-settlements.update', $settlement) }}" data-confirmation data-confirm-title="{{ $label }}" data-confirm-message="{{ $status === 'paid' ? __('Mark this settlement as paid only after the external manual payment is complete.') : __('Cancel this pending settlement reservation?') }}" data-confirm-item="{{ $settlement->deliveryUser->name }} · {{ $settlement->amount }} {{ $settlement->currency }} · {{ $settlement->reference }}" data-confirm-label="{{ $label }}" data-confirm-variant="{{ $status === 'paid' ? 'neutral' : 'danger' }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="{{ $status }}">
                                                <button class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold dark:border-slate-600">{{ $label }}</button>
                                            </form>
                                        @endforeach
                                    </div>
                                @endcan
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('No delivery settlements have been recorded.') }}</p>
                    @endforelse
                </div>
            </section>

            @can('payments.manage')
                <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Record a manual refund') }}</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('Refund amounts are split between items and delivery. The platform commission reversal is calculated from the immutable order rate. No refund is sent through CinetPay.') }}</p>
                    <div class="mt-4 space-y-4">
                        @forelse ($orders as $order)
                            @php($snapshot = $order->latestFinancialSnapshot)
                            <form method="POST" action="{{ route('admin.finance.refunds.store', $order) }}" class="grid gap-3 rounded-xl border border-slate-200 p-4 md:grid-cols-5 dark:border-slate-700" data-confirmation data-confirm-title="{{ __('Create pending refund') }}" data-confirm-message="{{ __('Create a pending refund record; no money will be sent automatically.') }}" data-confirm-item="{{ $order->order_number }} · {{ $order->total }} {{ $order->currency }}" data-confirm-label="{{ __('Create pending refund') }}" data-confirm-variant="neutral">
                                @csrf
                                <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                                <div class="md:col-span-2">
                                    <p class="font-semibold">{{ $order->order_number }} · {{ $order->store?->name ?? $order->store_name }}</p>
                                    <p class="text-sm text-slate-500">{{ $order->total }} {{ $order->currency }} · {{ __('Status') }}: {{ $order->status }}</p>
                                </div>
                                <label class="text-xs">{{ __('Items refunded') }}<input name="item_amount" type="number" min="0" step="0.01" value="0.00" required data-confirm-detail="{{ __('Items refunded') }}" class="sombra-input mt-1 w-full rounded-lg"></label>
                                <label class="text-xs">{{ __('Delivery refunded') }}<input name="delivery_amount" type="number" min="0" step="0.01" value="0.00" required data-confirm-detail="{{ __('Delivery refunded') }}" class="sombra-input mt-1 w-full rounded-lg"></label>
                                <label class="text-xs">{{ __('Reason') }}<input name="reason" maxlength="2000" required data-confirm-detail="{{ __('Reason') }}" class="sombra-input mt-1 w-full rounded-lg"></label>
                                <button @disabled(!$snapshot || $snapshot->commission_rate === null) class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white disabled:opacity-50 md:col-span-5">{{ __('Create pending refund') }}</button>
                            </form>
                        @empty
                            <p class="text-sm text-slate-500">{{ __('No verified paid orders are available for refund.') }}</p>
                        @endforelse
                    </div>
                </section>
            @endcan

            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('Refund history') }}</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($refunds as $refund)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                            <div>
                                <p class="font-semibold">{{ $refund->order->order_number }} · {{ $refund->amount }} {{ $refund->currency }}</p>
                                <p class="text-sm text-slate-500">{{ __('Items') }} {{ $refund->item_amount }} · {{ __('Delivery') }} {{ $refund->delivery_amount }} · {{ __('Commission reversed') }} {{ $refund->commission_reversal }}</p>
                                <p class="text-xs text-slate-500">{{ $refund->reason }} · {{ __('Status') }}: {{ __(ucfirst($refund->status)) }} @if($refund->reference) · {{ $refund->payment_method }} · {{ $refund->reference }} @endif</p>
                            </div>
                            @if ($refund->status === \App\Models\OrderRefund::STATUS_PENDING)
                                @can('payments.manage')
                                    <div class="flex flex-wrap gap-2">
                                        <form method="POST" action="{{ route('admin.finance.refunds.update', $refund) }}" class="flex gap-2" data-confirmation data-confirm-title="{{ __('Confirm manually refunded') }}" data-confirm-message="{{ __('Confirm this refund only after completing the manual payment.') }}" data-confirm-item="{{ $refund->order->order_number }} · {{ $refund->amount }} {{ $refund->currency }}" data-confirm-label="{{ __('Confirm manually refunded') }}" data-confirm-variant="neutral">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="status" value="refunded">
                                            <input name="payment_method" maxlength="50" placeholder="{{ __('Manual method') }}" required data-confirm-detail="{{ __('Manual method') }}" class="sombra-input w-32 rounded-lg text-xs">
                                            <input name="reference" maxlength="120" placeholder="{{ __('Refund reference') }}" required data-confirm-detail="{{ __('Refund reference') }}" class="sombra-input w-36 rounded-lg text-xs">
                                            <button class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white">{{ __('Confirm manually refunded') }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.finance.refunds.update', $refund) }}" data-confirmation data-confirm-title="{{ __('Cancel refund') }}" data-confirm-message="{{ __('Cancel this pending refund.') }}" data-confirm-item="{{ $refund->order->order_number }} · {{ $refund->amount }} {{ $refund->currency }}" data-confirm-label="{{ __('Cancel') }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="status" value="cancelled">
                                            <input type="hidden" name="payment_method" value="">
                                            <button class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold dark:border-slate-600">{{ __('Cancel') }}</button>
                                        </form>
                                    </div>
                                @endcan
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('No refunds have been recorded.') }}</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
