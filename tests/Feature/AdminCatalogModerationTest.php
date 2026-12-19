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

class AdminCatalogModerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_activate_and_suspend_stores(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $store = $this->makeStore(Vendor::STATUS_ACTIVE, Store::STATUS_PENDING);

        $this->actingAs($admin)
            ->get(route('admin.stores.index'))
            ->assertOk()
            ->assertSee($store->name)
            ->assertSee(route('admin.stores.activate', $store), false);

        $this->actingAs($admin)
            ->patch(route('admin.stores.activate', $store))
            ->assertRedirect();

        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'status' => Store::STATUS_ACTIVE,
        ]);

        $this->patch(route('admin.stores.suspend', $store))
            ->assertRedirect();

        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'status' => Store::STATUS_SUSPENDED,
        ]);
    }

    public function test_store_cannot_be_activated_before_its_vendor(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $store = $this->makeStore(Vendor::STATUS_PENDING, Store::STATUS_PENDING);

        $this->actingAs($admin)
            ->from(route('admin.stores.index'))
            ->patch(route('admin.stores.activate', $store))
            ->assertRedirect(route('admin.stores.index'))
            ->assertSessionHasErrors('store');

        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'status' => Store::STATUS_PENDING,
        ]);
    }

    public function test_store_without_business_category_or_complete_location_cannot_be_activated(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $store = $this->makeStore(Vendor::STATUS_ACTIVE, Store::STATUS_PENDING);
        $store->update(['category_id' => null, 'neighborhood' => null]);

        $this->actingAs($admin)
            ->from(route('admin.stores.index'))
            ->patch(route('admin.stores.activate', $store))
            ->assertRedirect(route('admin.stores.index'))
            ->assertSessionHasErrors('store');

        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'status' => Store::STATUS_PENDING,
        ]);
    }

    public function test_admin_can_publish_and_archive_products(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $store = $this->makeStore(Vendor::STATUS_ACTIVE, Store::STATUS_ACTIVE);
        $category = $this->makeCategory(true);
        $product = $this->makeProduct($store, $category);

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee(route('admin.products.activate', $product), false);

        $this->actingAs($admin)
            ->patch(route('admin.products.activate', $product))
            ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'status' => Product::STATUS_ACTIVE,
        ]);

        $this->patch(route('admin.products.archive', $product))
            ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'status' => Product::STATUS_ARCHIVED,
        ]);
    }

    public function test_admin_can_feature_only_published_products_in_stock(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $store = $this->makeStore(Vendor::STATUS_ACTIVE, Store::STATUS_ACTIVE);
        $category = $this->makeCategory(true);
        $product = $this->makeProduct($store, $category);

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->from(route('admin.products.index'))
            ->patch(route('admin.products.featured', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasErrors('product');

        $product->update(['status' => Product::STATUS_ACTIVE]);

        $this->patch(route('admin.products.featured', $product))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'is_featured' => true,
        ]);

        $this->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee(route('admin.products.featured', $product), false);

        $this->patch(route('admin.products.archive', $product))->assertRedirect();
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'is_featured' => false,
            'status' => Product::STATUS_ARCHIVED,
        ]);
    }

    public function test_product_publication_requires_active_vendor_store_and_category(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $store = $this->makeStore(Vendor::STATUS_ACTIVE, Store::STATUS_PENDING);
        $category = $this->makeCategory(true);
        $product = $this->makeProduct($store, $category);

        $this->actingAs($admin)
            ->from(route('admin.products.index'))
            ->patch(route('admin.products.activate', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasErrors('product');

        $store->update(['status' => Store::STATUS_ACTIVE]);
        $category->update(['is_active' => false]);

        $this->from(route('admin.products.index'))
            ->patch(route('admin.products.activate', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasErrors('product');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'status' => Product::STATUS_DRAFT,
        ]);
    }

    public function test_product_with_zero_price_cannot_be_published(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $store = $this->makeStore(Vendor::STATUS_ACTIVE, Store::STATUS_ACTIVE);
        $product = $this->makeProduct($store, $this->makeCategory(true));
        $product->update(['price' => 0]);

        $this->actingAs($admin)
            ->from(route('admin.products.index'))
            ->patch(route('admin.products.activate', $product))
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasErrors('product');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'status' => Product::STATUS_DRAFT,
            'price' => 0,
        ]);
        $this->assertFalse(Product::query()->availableForPurchase()->whereKey($product->id)->exists());
    }

    public function test_non_admins_cannot_moderate_stores_or_products(): void
    {
        $vendorUser = User::factory()->create();
        $vendorUser->assignRole('vendor');
        $store = $this->makeStore(Vendor::STATUS_ACTIVE, Store::STATUS_PENDING);
        $product = $this->makeProduct($store, $this->makeCategory(true));

        $this->actingAs($vendorUser)
            ->get(route('admin.stores.index'))
            ->assertForbidden();

        $this->patch(route('admin.stores.activate', $store))
            ->assertForbidden();

        $this->patch(route('admin.products.activate', $product))
            ->assertForbidden();
    }

    public function test_admin_catalog_screens_are_translated_in_french_and_english(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->withSession(['locale' => 'fr'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Vue d’ensemble')
            ->assertSee('Gestion du catalogue');

        $this->withSession(['locale' => 'en'])
            ->get(route('admin.stores.index'))
            ->assertOk()
            ->assertSee('Stores')
            ->assertSee('Review stores before making them visible in the marketplace.');

        $this->withSession(['locale' => 'fr'])
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Produits')
            ->assertSee('Contrôlez les produits réels soumis au catalogue public.');
    }

    private function makeStore(string $vendorStatus, string $storeStatus): Store
    {
        $vendor = Vendor::factory()->create(['status' => $vendorStatus]);
        $businessCategory = Category::create([
            'name' => 'Business category '.$vendor->id,
            'slug' => 'business-category-'.$vendor->id,
            'is_active' => true,
            'is_store_category' => true,
        ]);

        return Store::create([
            'vendor_id' => $vendor->id,
            'category_id' => $businessCategory->id,
            'name' => 'Boutique locale',
            'slug' => 'boutique-locale-'.$vendor->id,
            'city' => 'Kinshasa',
            'province' => 'Kinshasa',
            'commune' => 'Gombe',
            'neighborhood' => 'Centre',
            'status' => $storeStatus,
        ]);
    }

    private function makeCategory(bool $active): Category
    {
        return Category::create([
            'name' => 'Alimentation',
            'slug' => 'alimentation',
            'is_active' => $active,
            'is_store_category' => false,
        ]);
    }

    private function makeProduct(Store $store, Category $category): Product
    {
        return Product::create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'name' => 'Produit local',
            'slug' => 'produit-local-'.$store->id,
            'price' => 1000,
            'currency' => 'CDF',
            'stock' => 5,
            'status' => Product::STATUS_DRAFT,
        ]);
    }
}
