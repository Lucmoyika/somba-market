<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
            'services.facebook.client_id' => null,
            'services.facebook.client_secret' => null,
        ]);

        $response = $this->get('/login');

        $response->assertRedirect(route('home', ['auth' => 'login'], absolute: false));
        $this->get(route('home', ['auth' => 'login']))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('public-login-email', false)
            ->assertSee('Mot de passe')
            ->assertSee('Se souvenir de moi')
            ->assertSee('Se connecter')
            ->assertSee('Mot de passe oublié ?')
            ->assertSee('Continuer avec Google')
            ->assertSee('Continuer avec Facebook')
            ->assertSee('Certaines options de connexion sociale nécessitent une configuration côté serveur.');
    }

    public function test_unconfigured_social_provider_routes_are_not_available(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
            'services.facebook.client_id' => null,
            'services.facebook.client_secret' => null,
        ]);

        $this->get(route('google.login'))->assertStatus(503);
        $this->get(route('facebook.login'))->assertStatus(503);
    }

    public function test_facebook_login_creates_a_customer_and_returns_to_the_public_site(): void
    {
        config([
            'services.facebook.client_id' => 'facebook-client',
            'services.facebook.client_secret' => 'facebook-secret',
        ]);

        $identity = \Laravel\Socialite\Two\User::fake([
            'id' => 'facebook-123',
            'name' => 'Facebook Customer',
            'email' => 'facebook@example.com',
        ]);
        $driver = \Mockery::mock();
        $driver->shouldReceive('user')->once()->andReturn($identity);
        Socialite::shouldReceive('driver')->once()->with('facebook')->andReturn($driver);

        $this->get(route('facebook.callback'))
            ->assertRedirect(route('home', absolute: false));

        $user = User::where('email', 'facebook@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('facebook-123', $user->facebook_id);
        $this->assertTrue($user->hasRole('customer'));
    }

    public function test_google_login_creates_a_customer_with_a_verified_email(): void
    {
        config([
            'services.google.client_id' => 'google-client',
            'services.google.client_secret' => 'google-secret',
        ]);

        $identity = \Laravel\Socialite\Two\User::fake([
            'id' => 'google-123',
            'name' => 'Google Customer',
            'email' => 'google@example.com',
            'email_verified' => true,
        ]);
        $driver = \Mockery::mock();
        $driver->shouldReceive('user')->once()->andReturn($identity);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($driver);

        $this->get(route('google.callback'))
            ->assertRedirect(route('home', absolute: false));

        $user = User::where('email', 'google@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-123', $user->google_id);
        $this->assertTrue($user->hasRole('customer'));
    }

    public function test_google_login_rejects_an_unverified_email(): void
    {
        config([
            'services.google.client_id' => 'google-client',
            'services.google.client_secret' => 'google-secret',
        ]);

        $identity = \Laravel\Socialite\Two\User::fake([
            'id' => 'google-unverified',
            'email' => 'unverified@example.com',
        ]);
        $driver = \Mockery::mock();
        $driver->shouldReceive('user')->once()->andReturn($identity);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($driver);

        $this->get(route('google.callback'))
            ->assertRedirect(route('home', ['auth' => 'login'], absolute: false))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'unverified@example.com']);
    }

    public function test_staff_users_with_a_customer_role_are_sent_to_the_staff_dashboard(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('customer', 'web'));
        $user->assignRole(Role::findOrCreate('admin', 'web'));

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_customer_role_does_not_override_a_delivery_dashboard(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('customer', 'web'));
        $user->assignRole(Role::findOrCreate('delivery', 'web'));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('delivery.dashboard'));
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('customer', 'web'));

        $this->get(route('customer.checkout.create'))->assertRedirect(route('login'));
        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
    }

    public function test_invalid_login_returns_to_the_public_login_dialog(): void
    {
        User::factory()->create();

        $this->from(route('home', ['auth' => 'login'], absolute: false))
            ->post('/login', [
                'email' => 'test@example.com',
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('home', ['auth' => 'login'], absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }
}
