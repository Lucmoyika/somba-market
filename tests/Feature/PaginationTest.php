<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaginationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_table_uses_numbered_pagination_and_allows_page_size_changes(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $vendor = Vendor::factory()->create(['status' => Vendor::STATUS_ACTIVE]);

        foreach (range(1, 12) as $number) {
            Store::create([
                'vendor_id' => $vendor->id,
                'name' => sprintf('Pagination Store %02d', $number),
                'slug' => sprintf('pagination-store-%02d', $number),
                'status' => Store::STATUS_PENDING,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.stores.index'))
            ->assertOk()
            ->assertSee('Pagination Store 01')
            ->assertSee('Pagination Store 10')
            ->assertDontSee('Pagination Store 11')
            ->assertSee('page=2')
            ->assertSee('10 / page');

        $this->get(route('admin.stores.index', ['per_page' => 20]))
            ->assertOk()
            ->assertSee('Pagination Store 12')
            ->assertSee('per_page=20');
    }

    public function test_invalid_page_size_is_rejected(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.stores.index', ['per_page' => 5]))
            ->assertRedirect()
            ->assertSessionHasErrors('per_page');
    }

    public function test_livewire_vendor_table_uses_shared_pagination_controls(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        Vendor::factory()->count(12)->create();

        $this->actingAs($admin)
            ->get(route('vendors.index'))
            ->assertOk()
            ->assertSee('wire:model.live="perPage"', false)
            ->assertSee('wire:click="gotoPage(2)"', false);
    }

    public function test_super_admin_role_table_is_paginated(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('super_admin');

        foreach (range(1, 5) as $number) {
            Role::create([
                'name' => 'custom_role_'.$number,
                'guard_name' => 'web',
            ]);
        }

        $this->actingAs($owner)
            ->get(route('super-admin.roles.index'))
            ->assertOk()
            ->assertSee('page=2')
            ->assertSee('10 / page');
    }
}
