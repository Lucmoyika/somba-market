<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PaginationSize;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        return view('super-admin.admins.index', [
            'admins' => User::role('admin')->with('roles')
                ->orderBy('name')
                ->paginate(PaginationSize::fromRequest($request))
                ->withQueryString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $user = User::where('email', $validated['email'])->firstOrFail();
        $user->assignRole(Role::findOrCreate('admin', 'web'));

        return to_route('super-admin.admins.index')->with('status', __('Administrator access granted.'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            throw ValidationException::withMessages([
                'admin' => __('You cannot remove your own administrator access.'),
            ]);
        }

        abort_unless($user->hasRole('admin'), 404);

        $user->removeRole(Role::findOrCreate('admin', 'web'));

        return to_route('super-admin.admins.index')->with('status', __('Administrator access removed.'));
    }
}
