<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Spatie\Permission\Models\Role;

class SocialAuthController extends Controller
{
    private const PROVIDER_ID_COLUMNS = [
        'google' => 'google_id',
        'facebook' => 'facebook_id',
    ];

    public function redirectToProvider(string $provider): RedirectResponse
    {
        $this->ensureProviderConfigured($provider);

        return Socialite::driver($provider)->redirect();
    }

    public function handleCallback(Request $request, string $provider): RedirectResponse
    {
        $this->ensureProviderConfigured($provider);

        if ($request->filled('error')) {
            return $this->loginError(__('Social sign-in was cancelled.'));
        }

        $identity = Socialite::driver($provider)->user();
        $providerId = (string) $identity->getId();
        $email = Str::lower(trim((string) $identity->getEmail()));
        $idColumn = self::PROVIDER_ID_COLUMNS[$provider];

        if ($providerId === '') {
            return $this->loginError(__('The social provider did not return an account identifier.'));
        }

        $user = User::query()->where($idColumn, $providerId)->first();

        if ($user === null) {
            if ($email === '' || ! $this->hasVerifiedEmail($provider, $identity->getRaw())) {
                return $this->loginError(__('This provider must share a verified email address to create or link an account.'));
            }

            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->first();

            if ($user !== null && filled($user->{$idColumn})) {
                return $this->loginError(__('This email is already linked to a different social account.'));
            }

            if ($user === null) {
                $user = User::create([
                    'name' => $identity->getName() ?: __('Marketplace customer'),
                    'email' => $email,
                    'password' => Str::random(48),
                    $idColumn => $providerId,
                    'email_verified_at' => now(),
                ]);
                $user->assignRole(Role::findOrCreate('customer', 'web'));
            } else {
                $user->forceFill([
                    $idColumn => $providerId,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();
            }
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->hasRole('customer') && ! $user->hasAnyRole(['super_admin', 'admin', 'delivery', 'support'])) {
            return redirect()->route('home');
        }

        return redirect()->intended(route('dashboard'));
    }

    private function ensureProviderConfigured(string $provider): void
    {
        abort_unless(array_key_exists($provider, self::PROVIDER_ID_COLUMNS), 404);
        abort_unless(
            filled(config("services.{$provider}.client_id")) && filled(config("services.{$provider}.client_secret")),
            503,
            __(':provider sign-in is not configured.', ['provider' => Str::headline($provider)])
        );
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    private function hasVerifiedEmail(string $provider, array $profile): bool
    {
        if ($provider === 'google') {
            return filter_var($profile['email_verified'] ?? $profile['verified_email'] ?? false, FILTER_VALIDATE_BOOLEAN);
        }

        return $provider === 'facebook' && filled($profile['email'] ?? null);
    }

    private function loginError(string $message): RedirectResponse
    {
        return redirect()
            ->route('home', ['auth' => 'login'])
            ->withErrors(['email' => $message]);
    }
}
