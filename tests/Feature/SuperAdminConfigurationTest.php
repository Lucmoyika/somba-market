<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SuperAdminConfigurationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_super_admin_can_create_configure_assign_and_delete_custom_roles(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('super_admin');
        $member = User::factory()->create();
        $permission = Permission::findByName('products.moderate', 'web');

        $this->actingAs($owner)
            ->withSession(['locale' => 'en'])
            ->post(route('super-admin.roles.store'), [
                'name' => 'catalog_reviewer',
                'permissions' => [$permission->id],
            ])
            ->assertRedirect();

        $role = Role::findByName('catalog_reviewer', 'web');
        $this->assertTrue($role->hasPermissionTo('products.moderate'));

        $this->post(route('super-admin.roles.members.store', $role), ['email' => $member->email])
            ->assertRedirect(route('super-admin.roles.edit', $role));
        $this->assertTrue($member->fresh()->hasRole($role));
        $this->actingAs($member)->get(route('admin.products.index'))->assertOk();

        $this->actingAs($owner)->delete(route('super-admin.roles.destroy', $role))->assertStatus(422);

        $this->actingAs($owner)->put(route('super-admin.roles.update', $role), [
            'permissions' => [],
        ])->assertRedirect(route('super-admin.roles.edit', $role));
        $this->assertFalse($role->fresh()->hasPermissionTo('products.moderate'));
        $this->actingAs($member)->get(route('admin.products.index'))->assertForbidden();

        $this->actingAs($owner)
            ->delete(route('super-admin.roles.members.destroy', [$role, $member]))
            ->assertRedirect(route('super-admin.roles.edit', $role));
        $this->assertFalse($member->fresh()->hasRole($role));
        $this->actingAs($member)->get(route('admin.products.index'))->assertForbidden();

        $this->actingAs($owner)->delete(route('super-admin.roles.destroy', $role))
            ->assertRedirect(route('super-admin.roles.index'));
        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_platform_owner_permissions_cannot_be_assigned_to_another_role(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('super_admin');
        $protectedPermission = Permission::findByName('settings.manage', 'web');

        $this->actingAs($owner)
            ->post(route('super-admin.roles.store'), [
                'name' => 'unsafe_role',
                'permissions' => [$protectedPermission->id],
            ])
            ->assertSessionHasErrors('permissions');

        $this->assertDatabaseMissing('roles', ['name' => 'unsafe_role', 'guard_name' => 'web']);
        $this->get(route('super-admin.roles.edit', Role::findByName('super_admin', 'web')))
            ->assertNotFound();
    }

    public function test_operational_admin_cannot_manage_roles_or_platform_settings(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('super-admin.roles.index'))
            ->assertForbidden();

        $this->get(route('super-admin.settings.edit'))
            ->assertForbidden();
    }

    public function test_role_and_settings_pages_are_available_in_french_and_english(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('super_admin');

        $this->actingAs($owner)
            ->withSession(['locale' => 'en'])
            ->get(route('super-admin.roles.index'))
            ->assertOk()
            ->assertSee('Manage roles and permissions');

        $this->withSession(['locale' => 'fr'])
            ->get(route('super-admin.roles.index'))
            ->assertOk()
            ->assertSee('Gérer les rôles et permissions');

        $this->get(route('super-admin.settings.edit'))
            ->assertOk()
            ->assertSee('Réglages de la plateforme');
    }

    public function test_role_permission_changes_take_effect_on_admin_routes(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk();

        $adminRole = Role::findByName('admin', 'web');
        $adminRole->revokePermissionTo('products.moderate');

        $this->get(route('admin.products.index'))->assertForbidden();
    }

    public function test_super_admin_can_save_settings_and_they_are_applied_to_the_public_site(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('super_admin');

        $this->actingAs($owner)
            ->withSession(['locale' => 'en'])
            ->put(route('super-admin.settings.update'), [
                'platform_name' => 'Somba Local',
                'support_email' => 'help@example.com',
                'support_phone' => '+243 000 000 000',
                'support_address' => 'Goma, RDC',
                'default_currency' => 'USD',
                'commission_rate' => '7.5',
            ])
            ->assertRedirect(route('super-admin.settings.edit'));

        $this->assertDatabaseHas('platform_settings', [
            'key' => 'commission_rate',
            'value' => '7.50',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Somba Local')
            ->assertSee('help@example.com')
            ->assertSee('+243 000 000 000');

        $this->assertSame('USD', PlatformSetting::values()['default_currency']);
    }

    public function test_settings_reject_unsupported_currency_and_invalid_commission(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('super_admin');

        $this->actingAs($owner)
            ->put(route('super-admin.settings.update'), [
                'platform_name' => 'Somba Market',
                'default_currency' => 'EUR',
                'commission_rate' => '100.01',
            ])
            ->assertSessionHasErrors(['default_currency', 'commission_rate']);

        $this->assertDatabaseMissing('platform_settings', ['key' => 'default_currency']);
    }

    public function test_new_vendor_products_use_the_current_default_currency(): void
    {
        PlatformSetting::create(['key' => 'default_currency', 'value' => 'USD']);
        $user = User::factory()->create();
        $user->assignRole('vendor');
        $vendor = Vendor::factory()->create(['user_id' => $user->id, 'status' => Vendor::STATUS_ACTIVE]);
        $store = Store::create([
            'vendor_id' => $vendor->id,
            'name' => 'Currency store',
            'slug' => 'currency-store',
            'status' => Store::STATUS_ACTIVE,
        ]);
        $category = Category::create([
            'name' => 'General',
            'slug' => 'general',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('vendor.products.store'), [
                'store_id' => $store->id,
                'category_id' => $category->id,
                'name' => 'New currency product',
                'price' => 3.5,
                'stock' => 3,
            ])
            ->assertRedirect(route('vendor.products.index'));

        $this->assertSame(
            'USD',
            Product::where('name', 'New currency product')->firstOrFail()->currency
        );
    }
}
