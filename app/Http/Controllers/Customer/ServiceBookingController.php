<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ServiceBooking;
use App\Models\StoreService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ServiceBookingController extends Controller
{
    public function index(Request $request): View
    {
        $bookings = $request->user()
            ->serviceBookings()
            ->with('service.store:id,name,slug,province')
            ->latest()
            ->paginate(10);

        return view('customer.service-bookings.index', compact('bookings'));
    }

    public function store(Request $request, StoreService $service): RedirectResponse
    {
        abort_unless(StoreService::query()->availableForBooking()->whereKey($service->id)->exists(), 404);

        $allowedModes = match ($service->booking_mode) {
            StoreService::MODE_DIRECT => ['direct'],
            StoreService::MODE_BOTH => ['quote', 'direct'],
            default => ['quote'],
        };
        $details = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'request_mode' => ['required', Rule::in($allowedModes)],
            'requested_for' => [
                Rule::requiredIf($request->input('request_mode') === 'direct'),
                'nullable',
                'date',
                'after_or_equal:today',
            ],
            'service_address' => ['nullable', 'string', 'max:2000'],
            'notes' => [
                Rule::requiredIf($request->input('request_mode') === 'quote'),
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $request->user()->serviceBookings()->create([
            'store_service_id' => $service->id,
            ...$details,
            'unit_price' => $details['request_mode'] === 'direct' ? $service->price : null,
            'currency' => $details['request_mode'] === 'direct' ? $service->currency : null,
            'status' => ServiceBooking::STATUS_PENDING,
        ]);

        return to_route('customer.service-bookings.index')
            ->with('success', $details['request_mode'] === 'direct'
                ? __('Your booking request was sent at the listed price. The provider will confirm availability.')
                : __('Your quote request was sent. The provider will reply with a price.'));
    }

    public function cancel(Request $request, ServiceBooking $booking): RedirectResponse
    {
        $booking = $request->user()->serviceBookings()->whereKey($booking->id)->firstOrFail();

        if (in_array($booking->status, [ServiceBooking::STATUS_PENDING, ServiceBooking::STATUS_QUOTED], true)) {
            $booking->update(['status' => ServiceBooking::STATUS_CANCELLED]);
        }

        return to_route('customer.service-bookings.index')
            ->with('success', __('Your service request was cancelled.'));
    }

    public function acceptQuote(Request $request, ServiceBooking $booking): RedirectResponse
    {
        DB::transaction(function () use ($request, $booking): void {
            $booking = $request->user()->serviceBookings()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_unless(
                $booking->status === ServiceBooking::STATUS_QUOTED
                    && $booking->quote_valid_until !== null
                    && $booking->quote_valid_until->isFuture(),
                409,
                __('This quote is no longer available.'),
            );

            $booking->update([
                'status' => ServiceBooking::STATUS_ACCEPTED,
                'accepted_at' => now(),
            ]);
        });

        return to_route('customer.service-bookings.index')
            ->with('success', __('You accepted the provider quote.'));
    }
}
