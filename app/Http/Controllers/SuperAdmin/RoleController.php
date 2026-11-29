<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PaginationSize;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    private const PROTECTED_ROLE_NAMES = ['admin', 'customer', 'delivery', 'support', 'super_admin', 'vendor'];

    private const PLATFORM_PERMISSION_NAMES = ['admins.manage', 'roles.manage', 'permissions.manage', 'settings.manage'];

    public function index(Request $request): View
    {
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->withCount('permissions')
            ->orderBy('name')
            ->paginate(PaginationSize::fromRequest($request))
            ->withQueryString();

        $roles->getCollection()
            ->each(fn (Role $role) => $role->setAttribute('users_count', User::role($role)->count()));

        return view('super-admin.roles.index', compact('roles'));
    }

    public function create(): View
    {
        return view('super-admin.roles.form', [
            'role' => null,
            'permissionGroups' => $this->permissionGroups(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-z][a-z0-9_-]*$/',
                Rule::unique('roles', 'name')->where('guard_name', 'web'),
                Rule::notIn(self::PROTECTED_ROLE_NAMES),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', Rule::exists('permissions', 'id')->where('guard_name', 'web')],
        ]);
        $this->rejectPlatformPermissions($validated['permissions'] ?? []);

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);
        $role->syncPermissions($this->assignablePermissions($validated['permissions'] ?? []));
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return to_route('super-admin.roles.edit', $role)->with('status', __('Role created.'));
    }

    public function edit(Request $request, Role $role): View
    {
        $this->ensureWebRole($role);
        abort_if($role->name === 'super_admin', 404);

        return view('super-admin.roles.form', [
            'role' => $role->load('permissions'),
            'permissionGroups' => $this->permissionGroups(),
            'members' => User::role($role)
                ->orderBy('name')
                ->paginate(PaginationSize::fromRequest($request))
                ->withQueryString(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->ensureWebRole($role);
        abort_if($role->name === 'super_admin', 404);

        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', Rule::exists('permissions', 'id')->where('guard_name', 'web')],
        ]);
        $this->rejectPlatformPermissions($validated['permissions'] ?? []);

        $role->syncPermissions($this->assignablePermissions($validated['permissions'] ?? []));
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return to_route('super-admin.roles.edit', $role)->with('status', __('Role permissions updated.'));
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->ensureWebRole($role);

        abort_if(in_array($role->name, self::PROTECTED_ROLE_NAMES, true), 403);
        abort_if(User::role($role)->exists(), 422, __('Roles assigned to users cannot be deleted.'));

        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return to_route('super-admin.roles.index')->with('status', __('Role deleted.'));
    }

    public function addMember(Request $request, Role $role): RedirectResponse
    {
        $this->ensureAssignableRole($role);

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $user = User::where('email', $validated['email'])->firstOrFail();
        $user->assignRole($role);

        return to_route('super-admin.roles.edit', $role)->with('status', __('Role assigned to account.'));
    }

    public function removeMember(Role $role, User $user): RedirectResponse
    {
        $this->ensureAssignableRole($role);
        $user->removeRole($role);

        return to_route('super-admin.roles.edit', $role)->with('status', __('Role removed from account.'));
    }

    private function permissionGroups()
    {
        return Permission::query()
            ->where('guard_name', 'web')
            ->whereNotIn('name', self::PLATFORM_PERMISSION_NAMES)
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Permission $permission) => str($permission->name)->before('.')->toString());
    }

    private function assignablePermissions(array $permissionIds): array
    {
        return Permission::query()
            ->where('guard_name', 'web')
            ->whereNotIn('name', self::PLATFORM_PERMISSION_NAMES)
            ->whereIn('id', $permissionIds)
            ->get()
            ->all();
    }

    private function rejectPlatformPermissions(array $permissionIds): void
    {
        $includesPlatformPermission = Permission::query()
            ->whereIn('id', $permissionIds)
            ->whereIn('name', self::PLATFORM_PERMISSION_NAMES)
            ->exists();

        if ($includesPlatformPermission) {
            throw ValidationException::withMessages([
                'permissions' => __('Owner-only permissions cannot be assigned to other roles.'),
            ]);
        }
    }

    private function ensureWebRole(Role $role): void
    {
        abort_unless($role->guard_name === 'web', 404);
    }

    private function ensureAssignableRole(Role $role): void
    {
        $this->ensureWebRole($role);
        abort_if($role->name === 'super_admin', 404);
    }
}
