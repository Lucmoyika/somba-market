<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PromoteSuperAdmin extends Command
{
    protected $signature = 'somba:promote-super-admin {email : Email address of an existing account}';

    protected $description = 'Promote an existing account to platform super administrator';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No account exists with that email address.');

            return self::FAILURE;
        }

        if (! $this->confirm("Promote {$user->email} to super administrator? This replaces their current roles.")) {
            $this->info('No changes were made.');

            return self::SUCCESS;
        }

        $role = Role::findOrCreate('super_admin', 'web');
        $role->syncPermissions(Permission::query()->where('guard_name', 'web')->get());
        $user->syncRoles($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->info("{$user->email} is now a super administrator.");

        return self::SUCCESS;
    }
}
