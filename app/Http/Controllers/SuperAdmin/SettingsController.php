<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('super-admin.settings.edit', [
            'settings' => PlatformSetting::values(),
            'currencies' => ['CDF', 'USD'],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform_name' => ['required', 'string', 'max:80'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'support_phone' => ['nullable', 'string', 'max:32'],
            'support_address' => ['nullable', 'string', 'max:255'],
            'default_currency' => ['required', Rule::in(['CDF', 'USD'])],
            'commission_rate' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
        ]);

        $validated['commission_rate'] = number_format((float) $validated['commission_rate'], 2, '.', '');

        DB::transaction(function () use ($validated): void {
            foreach ($validated as $key => $value) {
                PlatformSetting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value]
                );
            }
        });

        return to_route('super-admin.settings.edit')->with('status', __('Platform settings saved.'));
    }
}
