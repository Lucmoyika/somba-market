<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\ServiceBooking;
use App\Models\StoreService;
use App\Support\PaginationSize;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ServiceBookingController extends Controller
{
    public function index(Request $request): View
    {
        $bookings = ServiceBooking::query()
            ->whereHas('service.store.vendor', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with(['customer:id,name', 'service:id,store_id,name,booking_mode,currency', 'service.store:id,name,province'])
            ->latest()
            ->paginate(PaginationSize::fromRequest($request))
            ->withQueryString();

        return view('vendor.service-bookings.index', compact('bookings'));
    }

    public function respond(Request $request, ServiceBooking $booking): RedirectResponse
    {
        $booking = DB::transaction(function () use ($request, $booking): ServiceBooking {
            $booking = ServiceBooking::query()
                ->whereKey($booking->id)
                ->whereHas('service.store.vendor', fn ($query) => $query->where('user_id', $request->user()->id))
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($booking->status === ServiceBooking::STATUS_PENDING, 409);

            if ($booking->request_mode === 'quote') {
                $response = $request->validate([
                    'provider_amount' => ['required', 'numeric', 'min:0', 'max:999999999'],
                    'provider_currency' => ['required', Rule::in(['CDF', 'USD'])],
                    'provider_message' => ['nullable', 'string', 'max:2000'],
                    'quote_valid_until' => ['nullable', 'date', 'after:now', 'before_or_equal:'.now()->addDays(30)->toDateString()],
                ]);

                $booking->update([
                    ...$response,
                    'quote_valid_until' => $response['quote_valid_until'] ?? now()->addDays(3),
                    'provider_responded_at' => now(),
                    'status' => ServiceBooking::STATUS_QUOTED,
                ]);

                return $booking->refresh();
            }

            $response = $request->validate([
                'action' => ['required', Rule::in(['confirm', 'reject'])],
                'provider_message' => ['nullable', 'string', 'max:2000'],
            ]);
            $booking->update([
                'provider_message' => $response['provider_message'] ?? null,
                'provider_responded_at' => now(),
                'status' => $response['action'] === 'confirm'
                    ? ServiceBooking::STATUS_CONFIRMED
                    : ServiceBooking::STATUS_REJECTED,
            ]);

            return $booking->refresh();
        });

        return to_route('vendor.service-bookings.index')
            ->with('success', $booking->request_mode === 'quote'
                ? __('Your quote was sent to the customer.')
                : __('Your booking response was sent to the customer.'));
    }
}
