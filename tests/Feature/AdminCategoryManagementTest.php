<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_create_update_and_delete_categories(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Santé & bien-être',
                'description' => 'Produits de santé.',
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.categories.index'));

        $category = Category::query()->where('slug', 'sante-bien-etre')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category), [
                'name' => 'Santé',
                'description' => 'Produits et services de santé.',
                'is_active' => 0,
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Santé',
            'slug' => 'sante',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_only_admins_can_open_category_management_routes(): void
    {
        $vendor = User::factory()->create();
        $vendor->assignRole('vendor');
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($vendor)
            ->get(route('admin.categories.index'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_dashboard_uses_database_counts_and_role_specific_links(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        Category::create([
            'name' => 'Alimentation',
            'slug' => 'alimentation',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.dashboard'), false)
            ->assertSee(route('admin.categories.index'), false)
            ->assertSee('Catégories');
    }

    public function test_categories_with_products_cannot_be_deleted(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $category = Category::create([
            'name' => 'Alimentation',
            'slug' => 'alimentation',
            'is_active' => true,
        ]);
        $vendor = Vendor::factory()->create(['status' => 'active']);
        $store = Store::create([
            'vendor_id' => $vendor->id,
            'name' => 'Marché local',
            'slug' => 'marche-local',
            'status' => 'active',
        ]);
        Product::create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'name' => 'Produit',
            'slug' => 'produit',
            'price' => 1000,
            'currency' => 'CDF',
            'stock' => 1,
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.categories.index'))
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_category_used_by_a_store_cannot_be_deleted_or_unmarked_as_a_business_category(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $category = Category::create([
            'name' => 'Business category',
            'slug' => 'business-category',
            'is_active' => true,
            'is_store_category' => true,
        ]);
        $vendor = Vendor::factory()->create(['status' => 'active']);
        Store::create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'name' => 'Store with business category',
            'slug' => 'store-with-business-category',
            'city' => 'Kinshasa',
            'province' => 'Kinshasa',
            'commune' => 'Gombe',
            'neighborhood' => 'Centre',
            'status' => Store::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.categories.index'))
            ->put(route('admin.categories.update', $category), [
                'name' => $category->name,
                'is_active' => 1,
                'is_store_category' => 0,
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHasErrors('category');

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect();

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'is_store_category' => true,
        ]);
    }
}
