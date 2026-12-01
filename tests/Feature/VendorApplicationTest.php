<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use App\Services\VendorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VendorApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_apply_for_seller_access_without_getting_vendor_permissions_early(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole(Role::findOrCreate('customer', 'web'));

        $this->actingAs($customer)
            ->post(route('customer.vendor-application.store'), [
                'name' => 'Marché du Centre',
                'phone' => '+243 970 000 000',
                'email' => 'marche@example.com',
                'description' => 'Une boutique de produits frais et locaux.',
            ])
            ->assertRedirect(route('customer.vendor-application.create'));

        $vendor = Vendor::where('user_id', $customer->id)->firstOrFail();
        $this->assertSame(Vendor::STATUS_PENDING, $vendor->status);
        $this->assertSame('marche-du-centre-'.$customer->id, $vendor->slug);
        $this->assertTrue($customer->fresh()->hasRole('customer'));
        $this->assertFalse($customer->fresh()->hasRole('vendor'));
    }

    public function test_approving_a_seller_application_grants_vendor_access(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole(Role::findOrCreate('customer', 'web'));
        $vendor = Vendor::factory()->create([
            'user_id' => $customer->id,
            'status' => Vendor::STATUS_PENDING,
        ]);

        app(VendorService::class)->activate($vendor);

        $this->assertSame(Vendor::STATUS_ACTIVE, $vendor->fresh()->status);
        $this->assertTrue($customer->fresh()->hasRole('vendor'));
    }

    public function test_seller_application_page_requires_a_customer_account(): void
    {
        $this->get(route('customer.vendor-application.create'))
            ->assertRedirect(route('login'));
    }
}
