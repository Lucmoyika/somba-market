<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VendorApplicationController extends Controller
{
    public function create(Request $request): View
    {
        return view('customer.vendor-application', [
            'vendor' => $request->user()->vendor,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->vendor()->exists()) {
            return to_route('customer.vendor-application.create')
                ->with('status', __('A seller application already exists for your account.'));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
        ]);

        $baseSlug = Str::slug($validated['name']) ?: 'local-store';
        $slug = $baseSlug.'-'.$user->id;
        $suffix = 1;

        while (Vendor::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$user->id.'-'.$suffix;
            $suffix++;
        }

        $vendor = Vendor::firstOrCreate(
            ['user_id' => $user->id],
            [
                'name' => trim($validated['name']),
                'slug' => $slug,
                'phone' => trim($validated['phone']),
                'email' => filled($validated['email'] ?? null) ? trim($validated['email']) : $user->email,
                'description' => trim($validated['description']),
                'status' => Vendor::STATUS_PENDING,
            ]
        );

        if (! $vendor->wasRecentlyCreated) {
            return to_route('customer.vendor-application.create')
                ->with('status', __('A seller application already exists for your account.'));
        }

        return to_route('customer.vendor-application.create')
            ->with('status', __('Your seller application was submitted for review.'));
    }
}
