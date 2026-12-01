<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        if (
            $request->user()?->hasRole('customer')
            && ! $request->user()->hasAnyRole(['super_admin', 'admin', 'delivery', 'support'])
        ) {
            return redirect()->route('home');
        }

        return redirect()->intended(Fortify::redirects('login'));
    }
}
