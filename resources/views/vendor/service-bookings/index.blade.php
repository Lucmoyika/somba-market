<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">{{ __('Vendor workspace') }}</p>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-950 dark:text-white">{{ __('Service requests') }}</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ __('Respond to customer quote requests and direct bookings.') }}</p>
        </div>
    </x-slot>
    <main class="mx-auto max-w-5xl space-y-4 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('success'))
            <p role="status" class="rounded-xl bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{{ session('success') }}</p>
        @endif
        @forelse ($bookings as $booking)
            <article class="sombra-card p-5 sm:p-6">
                <div class="flex flex-col justify-between gap-4 sm:flex-row">
                    <div>
                        <h2 class="font-extrabold text-slate-950 dark:text-white">{{ $booking->service->name }}</h2>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $booking->customer_name }} · {{ $booking->customer_phone }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ $booking->service->store->name }} · {{ $booking->service->store->province ?: __('Province not set') }}</p>
                        <a href="{{ route('vendor.messages.service', $booking) }}" class="mt-2 inline-flex text-sm font-bold text-orange-700 hover:text-orange-900">{{ __('Message the customer') }} →</a>
                        <p class="mt-2 text-sm font-semibold">{{ $booking->request_mode === 'direct' ? __('Direct booking') : __('Request a quote') }} · {{ __(\Illuminate\Support\Str::headline($booking->status)) }}</p>
                        @if ($booking->requested_for)
                            <p class="mt-1 text-sm text-slate-600">{{ __('Preferred date') }}: {{ $booking->requested_for->format('Y-m-d') }}</p>
                        @endif
                        @if ($booking->notes)
                            <p class="mt-3 whitespace-pre-line text-sm text-slate-600">{{ $booking->notes }}</p>
                        @endif
                        @if ($booking->request_mode === 'direct')
                            <p class="mt-2 text-sm font-bold">{{ __('Fixed price') }}: {{ number_format((float) $booking->unit_price, 2, ',', ' ') }} {{ $booking->currency }}</p>
                        @endif
                    </div>
                    @if ($booking->status === \App\Models\ServiceBooking::STATUS_PENDING)
                        <form method="POST" action="{{ route('vendor.service-bookings.respond', $booking) }}" class="w-full space-y-3 sm:max-w-sm" data-confirmation data-confirm-title="{{ __('Respond to service request') }}" data-confirm-message="{{ __('The customer will be notified of this response.') }}" data-confirm-item="{{ $booking->service->name }}">
                            @csrf
                            @method('PATCH')
                            @if ($booking->request_mode === 'quote')
                                <label class="block text-sm font-semibold">{{ __('Quote amount') }}
                                    <input type="number" name="provider_amount" min="0" max="999999999" step="0.01" required data-confirm-detail="{{ __('Quote amount') }}" class="sombra-input mt-1.5 w-full rounded-xl">
                                </label>
                                <label class="block text-sm font-semibold">{{ __('Currency') }}
                                    <select name="provider_currency" required data-confirm-detail="{{ __('Currency') }}" class="sombra-input mt-1.5 w-full rounded-xl">
                                        @foreach (['CDF', 'USD'] as $currency)
                                            <option value="{{ $currency }}" @selected($currency === $booking->service->currency)>{{ $currency }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="block text-sm font-semibold">{{ __('Quote message') }}
                                    <textarea name="provider_message" rows="2" maxlength="2000" data-confirm-detail="{{ __('Quote message') }}" class="sombra-input mt-1.5 w-full rounded-xl"></textarea>
                                </label>
                                <label class="block text-sm font-semibold">{{ __('Quote expires on') }}
                                    <input type="date" name="quote_valid_until" min="{{ now()->addDay()->toDateString() }}" value="{{ now()->addDays(3)->toDateString() }}" data-confirm-detail="{{ __('Quote expires on') }}" class="sombra-input mt-1.5 w-full rounded-xl">
                                </label>
                                <button type="submit" data-confirm-title="{{ __('Send quote') }}" data-confirm-message="{{ __('Sending this quote makes the proposed price available to the customer.') }}" data-confirm-label="{{ __('Send quote') }}" data-confirm-variant="neutral" class="sombra-btn-primary w-full justify-center rounded-xl">{{ __('Send quote') }}</button>
                            @else
                                <label class="block text-sm font-semibold">{{ __('Response message') }}
                                    <textarea name="provider_message" rows="2" maxlength="2000" data-confirm-detail="{{ __('Response message') }}" class="sombra-input mt-1.5 w-full rounded-xl"></textarea>
                                </label>
                                <div class="flex gap-2">
                                    <button type="submit" name="action" value="confirm" data-confirm-title="{{ __('Confirm booking') }}" data-confirm-message="{{ __('Confirm this service booking?') }}" data-confirm-label="{{ __('Confirm booking') }}" data-confirm-variant="neutral" class="sombra-btn-primary flex-1 justify-center rounded-xl">{{ __('Confirm booking') }}</button>
                                    <button type="submit" name="action" value="reject" data-confirm-title="{{ __('Decline') }}" data-confirm-message="{{ __('Declining this service request closes it for the customer.') }}" data-confirm-label="{{ __('Decline') }}" class="sombra-btn-secondary flex-1 justify-center rounded-xl">{{ __('Decline') }}</button>
                                </div>
                            @endif
                        </form>
                    @elseif ($booking->provider_message)
                        <p class="max-w-sm rounded-xl bg-slate-50 p-4 text-sm text-slate-600">{{ $booking->provider_message }}</p>
                    @endif
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center">
                <p class="font-bold text-slate-900">{{ __('No service requests yet') }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ __('Customer requests for your services will appear here.') }}</p>
            </div>
        @endforelse
        <x-pagination :paginator="$bookings" />
    </main>
</x-app-layout>
