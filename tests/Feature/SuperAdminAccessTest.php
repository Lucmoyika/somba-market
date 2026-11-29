<?php

namespace Tests\Feature;

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_super_admin_can_access_its_dashboard_and_manage_operational_admins(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('super_admin');
        $account = User::factory()->create();

        $this->actingAs($owner)
            ->withSession(['locale' => 'en'])
            ->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertSee('Platform owner dashboard');

        $this->withSession(['locale' => 'fr'])
            ->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertSee('Tableau de bord du propriétaire');

        $this->post(route('super-admin.admins.store'), ['email' => $account->email])
            ->assertRedirect(route('super-admin.admins.index'));

        $this->assertTrue($account->fresh()->hasRole('admin'));

        $this->delete(route('super-admin.admins.destroy', $account))
            ->assertRedirect(route('super-admin.admins.index'));

        $this->assertFalse($account->fresh()->hasRole('admin'));
    }

    public function test_operational_admin_cannot_access_super_admin_area(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('super-admin.dashboard'))
            ->assertForbidden();

        $this->get(route('super-admin.admins.index'))
            ->assertForbidden();
    }

    public function test_admin_role_does_not_receive_platform_management_permissions(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->assertFalse($admin->can('admins.manage'));
        $this->assertFalse($admin->can('roles.manage'));
        $this->assertFalse($admin->can('permissions.manage'));
        $this->assertFalse($admin->can('settings.manage'));
    }

    public function test_super_admin_cannot_remove_its_own_access_through_admin_management(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('super_admin');

        $this->actingAs($owner)
            ->delete(route('super-admin.admins.destroy', $owner))
            ->assertSessionHasErrors('admin');

        $this->assertTrue($owner->fresh()->hasRole('super_admin'));
    }

    public function test_promotion_command_promotes_an_existing_account_after_confirmation(): void
    {
        $user = User::factory()->create();
        $user->assignRole('vendor');

        $this->artisan('somba:promote-super-admin', ['email' => $user->email])
            ->expectsConfirmation("Promote {$user->email} to super administrator? This replaces their current roles.", 'yes')
            ->expectsOutput("{$user->email} is now a super administrator.")
            ->assertExitCode(0);

        $this->assertTrue($user->fresh()->hasRole('super_admin'));
        $this->assertFalse($user->fresh()->hasRole('vendor'));
    }

    public function test_promotion_command_fails_when_the_account_does_not_exist(): void
    {
        $this->artisan('somba:promote-super-admin', ['email' => 'missing@example.com'])
            ->expectsOutput('No account exists with that email address.')
            ->assertExitCode(1);
    }

    public function test_new_registered_users_receive_customer_role(): void
    {
        $user = (new CreateNewUser)->create([
            'name' => 'New customer',
            'email' => 'customer@example.com',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
        ]);

        $this->assertTrue($user->hasRole('customer'));
    }
}
