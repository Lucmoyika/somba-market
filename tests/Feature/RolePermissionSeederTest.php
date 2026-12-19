<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_roles_exist(): void
    {
        $this->assertTrue(Role::where('name', 'admin')->where('guard_name', 'web')->exists());
        $this->assertTrue(Role::where('name', 'super_admin')->where('guard_name', 'web')->exists());
        $this->assertTrue(Role::where('name', 'vendor')->where('guard_name', 'web')->exists());
        $this->assertTrue(Role::where('name', 'customer')->where('guard_name', 'web')->exists());
        $this->assertTrue(Role::where('name', 'delivery')->where('guard_name', 'web')->exists());
        $this->assertTrue(Role::where('name', 'support')->where('guard_name', 'web')->exists());
    }

    public function test_admin_has_operational_permissions_without_platform_management(): void
    {
        $adminRole = Role::findByName('admin', 'web');

        $this->assertTrue($adminRole->hasPermissionTo('vendors.view'));
        $this->assertTrue($adminRole->hasPermissionTo('catalog.categories.manage'));
        $this->assertFalse($adminRole->hasPermissionTo('admins.manage'));
        $this->assertFalse($adminRole->hasPermissionTo('roles.manage'));
        $this->assertFalse($adminRole->hasPermissionTo('permissions.manage'));
        $this->assertFalse($adminRole->hasPermissionTo('settings.manage'));
    }

    public function test_super_admin_has_all_defined_permissions(): void
    {
        $superAdminRole = Role::findByName('super_admin', 'web');

        $this->assertSame(
            Permission::query()->where('guard_name', 'web')->pluck('name')->sort()->values()->all(),
            $superAdminRole->permissions()->pluck('name')->sort()->values()->all()
        );
    }

    public function test_reseeding_does_not_overwrite_role_permission_configuration(): void
    {
        $role = Role::findByName('admin', 'web');
        $role->revokePermissionTo('products.view');

        $this->seed(RolePermissionSeeder::class);

        $this->assertFalse($role->fresh()->hasPermissionTo('products.view'));
    }

    public function test_reseeding_refreshes_the_locked_super_admin_permission_set(): void
    {
        $role = Role::findByName('super_admin', 'web');
        $role->revokePermissionTo('products.moderate');

        $this->seed(RolePermissionSeeder::class);

        $this->assertTrue($role->fresh()->hasPermissionTo('products.moderate'));
    }

    public function test_reseeding_restores_the_customer_checkout_permission(): void
    {
        $role = Role::findByName('customer', 'web');
        $role->revokePermissionTo('orders.create');

        $this->seed(RolePermissionSeeder::class);

        $this->assertTrue($role->fresh()->hasPermissionTo('orders.create'));
    }

    public function test_reseeding_grants_order_history_without_granting_admin_permissions_to_customers(): void
    {
        $customerRole = Role::findByName('customer', 'web');
        $customerRole->revokePermissionTo('orders.view');

        $this->seed(RolePermissionSeeder::class);

        $customerRole = $customerRole->fresh();
        $this->assertTrue($customerRole->hasPermissionTo('orders.view'));
        $this->assertFalse($customerRole->hasPermissionTo('admins.manage'));
        $this->assertFalse(Role::findByName('admin', 'web')->hasPermissionTo('orders.view'));
    }

    public function test_permission_upgrade_migration_limits_an_existing_admin_role(): void
    {
        $role = Role::findByName('admin', 'web');
        $role->syncPermissions(Permission::query()->where('guard_name', 'web')->get());

        $migration = require database_path('migrations/2026_11_29_171100_limit_operational_admin_permissions.php');
        $migration->up();

        $expected = [
            'catalog.categories.manage',
            'products.moderate',
            'products.update',
            'products.view',
            'stores.moderate',
            'stores.update',
            'stores.view',
            'vendors.create',
            'vendors.delete',
            'vendors.update',
            'vendors.view',
        ];
        $actual = $role->fresh()->permissions()->pluck('name')->sort()->values()->all();

        $this->assertSame($expected, $actual);
        $this->assertFalse($role->fresh()->hasPermissionTo('settings.manage'));
    }

    public function test_user_can_receive_vendor_role(): void
    {
        $user = User::factory()->create();

        $user->assignRole('vendor');

        $this->assertTrue($user->hasRole('vendor'));
    }

    public function test_has_permission_to_works(): void
    {
        $user = User::factory()->create();

        $user->assignRole('vendor');

        $this->assertTrue($user->hasPermissionTo('products.create'));
        $this->assertFalse($user->hasPermissionTo('payments.manage'));
    }
}
