<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        $addresses = $request->user()->addresses()->orderByDesc('is_default')->orderBy('label')->get();

        return view('customer.addresses.index', compact('addresses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedAddress($request);
        $shouldBeDefault = $request->boolean('is_default')
            || ! $request->user()->addresses()->exists();

        DB::transaction(function () use ($request, $validated, $shouldBeDefault): void {
            if ($shouldBeDefault) {
                $request->user()->addresses()->update(['is_default' => false]);
            }

            $request->user()->addresses()->create([
                ...$validated,
                'is_default' => $shouldBeDefault,
            ]);
        });

        return to_route('customer.addresses.index')->with('success', __('Delivery address saved.'));
    }

    public function update(Request $request, CustomerAddress $address): RedirectResponse
    {
        $address = $request->user()->addresses()->whereKey($address->id)->firstOrFail();
        $validated = $this->validatedAddress($request);
        $shouldBeDefault = $request->boolean('is_default');

        DB::transaction(function () use ($request, $address, $validated, $shouldBeDefault): void {
            if ($shouldBeDefault) {
                $request->user()->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
            }

            $address->update([
                ...$validated,
                'is_default' => $shouldBeDefault,
            ]);
        });

        return to_route('customer.addresses.index')->with('success', __('Delivery address updated.'));
    }

    public function makeDefault(Request $request, CustomerAddress $address): RedirectResponse
    {
        $address = $request->user()->addresses()->whereKey($address->id)->firstOrFail();

        DB::transaction(function () use ($request, $address): void {
            $request->user()->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return to_route('customer.addresses.index')->with('success', __('Default delivery address updated.'));
    }

    public function destroy(Request $request, CustomerAddress $address): RedirectResponse
    {
        $address = $request->user()->addresses()->whereKey($address->id)->firstOrFail();
        $wasDefault = $address->is_default;

        DB::transaction(function () use ($request, $address, $wasDefault): void {
            $address->delete();

            if ($wasDefault) {
                $nextAddress = $request->user()->addresses()->oldest('id')->first();
                $nextAddress?->update(['is_default' => true]);
            }
        });

        return to_route('customer.addresses.index')->with('success', __('Delivery address removed.'));
    }

    private function validatedAddress(Request $request): array
    {
        return $request->validate([
            'label' => ['required', 'string', 'max:80'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'address' => ['required', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:120'],
            'province' => ['nullable', 'string', 'max:120'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'is_default' => ['sometimes', 'boolean'],
        ]);
    }
}
