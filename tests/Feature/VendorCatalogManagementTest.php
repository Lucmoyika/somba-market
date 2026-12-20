<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\StorePendingReviewNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorCatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_vendor_can_create_and_update_owned_stores_for_admin_review(): void
    {
        [$user, $vendor] = $this->makeVendor();
        $reviewer = User::factory()->create();
        $reviewer->assignRole('admin');
        $category = $this->makeCategory();
        $category->update(['is_store_category' => true]);

        $this->actingAs($user)
            ->post(route('vendor.stores.store'), [
                'name' => 'Marché de Goma',
                'category_id' => $category->id,
                'description' => 'Produits locaux.',
                'city' => 'Goma',
                'province' => 'Nord-Kivu',
                'commune' => 'Goma',
                'neighborhood' => 'Centre',
                'latitude' => '-1.6792',
                'longitude' => '29.2228',
            ])
            ->assertRedirect(route('vendor.stores.index'));

        $store = $vendor->stores()->where('name', 'Marché de Goma')->firstOrFail();
        $this->assertSame(Store::STATUS_PENDING, $store->status);
        $this->assertSame('marche-de-goma', $store->slug);
        $this->assertSame('-1.6792000', $store->latitude);
        $this->assertSame('29.2228000', $store->longitude);
        $notification = $reviewer->notifications()->firstOrFail();
        $this->assertSame(StorePendingReviewNotification::class, $notification->type);
        $this->assertSame($store->id, $notification->data['store_id']);

        $store->update(['status' => Store::STATUS_ACTIVE]);
        $notification->markAsRead();

        $this->actingAs($user)
            ->put(route('vendor.stores.update', $store), [
                'name' => 'Marché central',
                'category_id' => $category->id,
                'city' => 'Goma',
                'province' => 'Nord-Kivu',
                'commune' => 'Goma',
                'neighborhood' => 'Centre',
                'latitude' => '-1.6800',
                'longitude' => '29.2200',
                'status' => Store::STATUS_ACTIVE,
            ])
            ->assertRedirect(route('vendor.stores.index'));

        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'name' => 'Marché central',
            'status' => Store::STATUS_PENDING,
            'latitude' => '-1.6800000',
            'longitude' => '29.2200000',
        ]);
        $this->assertSame(2, $reviewer->notifications()->count());
        $this->actingAs($user)
            ->get(route('vendor.stores.edit', $store))
            ->assertOk()
            ->assertSee(__('Use my current location'))
            ->assertSee('type="hidden" name="latitude"', false)
            ->assertDontSee('type="number" name="latitude"', false);
    }

    public function test_store_coordinates_must_be_within_valid_ranges(): void
    {
        [$user] = $this->makeVendor();

        $this->actingAs($user)
            ->post(route('vendor.stores.store'), [
                'name' => 'Boutique invalide',
                'latitude' => 91,
                'longitude' => 181,
            ])
            ->assertSessionHasErrors(['latitude', 'longitude']);
    }

    public function test_store_coordinates_must_be_provided_together(): void
    {
        [$user] = $this->makeVendor();

        $this->actingAs($user)
            ->post(route('vendor.stores.store'), [
                'name' => 'Boutique incomplète',
                'latitude' => 0.1,
            ])
            ->assertSessionHasErrors('longitude');
    }

    public function test_new_store_requires_an_active_business_category_and_required_location(): void
    {
        [$user, $vendor] = $this->makeVendor();
        $productCategory = $this->makeCategory();

        $this->actingAs($user)
            ->from(route('vendor.stores.create'))
            ->post(route('vendor.stores.store'), [
                'name' => 'Boutique sans catégorie commerciale',
                'category_id' => $productCategory->id,
                'city' => 'Kinshasa',
                'province' => 'Kinshasa',
                'commune' => 'Gombe',
                'neighborhood' => 'Centre',
            ])
            ->assertRedirect(route('vendor.stores.create'))
            ->assertSessionHasErrors('category_id');

        $productCategory->update(['is_store_category' => true]);

        $this->post(route('vendor.stores.store'), [
            'name' => 'Boutique sans quartier',
            'category_id' => $productCategory->id,
            'city' => 'Kinshasa',
            'province' => 'Kinshasa',
            'commune' => 'Gombe',
        ])->assertSessionHasErrors('neighborhood');

        $this->assertSame(0, $vendor->stores()->count());
    }

    public function test_vendor_can_only_see_and_manage_own_stores_and_products(): void
    {
        [$user] = $this->makeVendor();
        [, $otherVendor] = $this->makeVendor();
        $otherStore = $otherVendor->stores()->create([
            'name' => 'Other store',
            'slug' => 'other-store',
            'status' => Store::STATUS_PENDING,
        ]);

        $this->actingAs($user)
            ->get(route('vendor.stores.index'))
            ->assertOk()
            ->assertDontSee('Other store');

        $this->put(route('vendor.stores.update', $otherStore), [
            'name' => 'Changed by another vendor',
        ])->assertForbidden();

        $category = $this->makeCategory();
        $product = $otherStore->products()->create([
            'category_id' => $category->id,
            'name' => 'Other product',
            'slug' => 'other-product',
            'price' => 1000,
            'currency' => 'CDF',
            'stock' => 1,
            'status' => Product::STATUS_DRAFT,
        ]);

        $this->get(route('vendor.products.index'))
            ->assertOk()
            ->assertDontSee('Other product');

        $this->get(route('vendor.products.edit', $product))->assertForbidden();
    }

    public function test_vendor_can_create_products_only_for_owned_stores_as_drafts(): void
    {
        [$user, $vendor] = $this->makeVendor();
        $store = $vendor->stores()->create([
            'name' => 'Boutique de Goma',
            'slug' => 'boutique-de-goma',
            'status' => Store::STATUS_ACTIVE,
        ]);
        $category = $this->makeCategory();

        $this->actingAs($user)
            ->post(route('vendor.products.store'), [
                'store_id' => $store->id,
                'category_id' => $category->id,
                'name' => 'Haricots rouges',
                'price' => 2500,
                'stock' => 12,
                'status' => Product::STATUS_ACTIVE,
                'is_demo' => true,
            ])
            ->assertRedirect(route('vendor.products.index'));

        $product = Product::query()->where('name', 'Haricots rouges')->firstOrFail();
        $this->assertSame(Product::STATUS_DRAFT, $product->status);
        $this->assertFalse($product->is_demo);
        $this->assertSame('CDF', $product->currency);

        [, $otherVendor] = $this->makeVendor();
        $otherStore = $otherVendor->stores()->create([
            'name' => 'Autre boutique',
            'slug' => 'autre-boutique',
            'status' => Store::STATUS_ACTIVE,
        ]);

        $this->post(route('vendor.products.store'), [
            'store_id' => $otherStore->id,
            'category_id' => $category->id,
            'name' => 'Intrusion',
            'price' => 1000,
            'stock' => 1,
        ])->assertNotFound();
    }

    public function test_vendor_cannot_submit_a_product_with_a_zero_price(): void
    {
        [$user, $vendor] = $this->makeVendor();
        $store = $vendor->stores()->create([
            'name' => 'Boutique à prix valide',
            'slug' => 'boutique-prix-valide',
            'status' => Store::STATUS_ACTIVE,
        ]);
        $category = $this->makeCategory();

        $this->actingAs($user)
            ->from(route('vendor.products.create'))
            ->post(route('vendor.products.store'), [
                'store_id' => $store->id,
                'category_id' => $category->id,
                'name' => 'Produit sans prix',
                'price' => 0,
                'stock' => 10,
            ])
            ->assertRedirect(route('vendor.products.create'))
            ->assertSessionHasErrors('price');

        $this->assertDatabaseMissing('products', ['slug' => 'produit-sans-prix']);
    }

    public function test_vendor_can_add_a_product_brand_and_gallery_for_the_public_detail_page(): void
    {
        [$user, $vendor] = $this->makeVendor();
        $store = $vendor->stores()->create([
            'name' => 'Boutique test détails',
            'slug' => 'boutique-test-details',
            'status' => Store::STATUS_ACTIVE,
        ]);
        $category = $this->makeCategory();

        $this->actingAs($user)
            ->post(route('vendor.products.store'), [
                'store_id' => $store->id,
                'category_id' => $category->id,
                'name' => 'Café local',
                'brand' => 'Kivu Origins',
                'price' => 3200,
                'stock' => 8,
                'image_url' => 'https://images.example.test/cafe-main.jpg',
                'gallery_images' => [
                    'https://images.example.test/cafe-side.jpg',
                    '',
                ],
            ])
            ->assertRedirect(route('vendor.products.index'));

        $product = Product::query()->where('name', 'Café local')->firstOrFail();
        $this->assertSame('Kivu Origins', $product->brand);
        $this->assertSame(['https://images.example.test/cafe-side.jpg'], $product->gallery_images);

        $product->update(['status' => Product::STATUS_ACTIVE]);

        $this->withSession(['locale' => 'en'])
            ->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('Kivu Origins')
            ->assertSee('https://images.example.test/cafe-main.jpg')
            ->assertSee('https://images.example.test/cafe-side.jpg');
    }

    public function test_vendor_without_stores_can_open_product_form_and_validation_is_localized(): void
    {
        [$user] = $this->makeVendor();

        $this->actingAs($user)
            ->get(route('vendor.products.create'))
            ->assertOk()
            ->assertSee('Créez une boutique avant d’ajouter des produits.');

        $this->withSession(['locale' => 'fr'])
            ->post(route('vendor.stores.store'), [])
            ->assertSessionHasErrors(['name']);

        $this->get(route('vendor.stores.create'))
            ->assertOk()
            ->assertSee('Le champ nom est obligatoire.');
    }

    public function test_editing_a_published_product_returns_it_to_draft_for_review(): void
    {
        [$user, $vendor] = $this->makeVendor();
        $store = $vendor->stores()->create([
            'name' => 'Boutique de Goma',
            'slug' => 'boutique-de-goma',
            'status' => Store::STATUS_ACTIVE,
        ]);
        $category = $this->makeCategory();
        $product = $store->products()->create([
            'category_id' => $category->id,
            'name' => 'Produit publié',
            'slug' => 'produit-publie',
            'price' => 1000,
            'currency' => 'CDF',
            'stock' => 5,
            'status' => Product::STATUS_ACTIVE,
        ]);

        $this->actingAs($user)
            ->put(route('vendor.products.update', $product), [
                'category_id' => $category->id,
                'name' => 'Produit modifié',
                'price' => 1200,
                'stock' => 4,
                'status' => Product::STATUS_ACTIVE,
            ])
            ->assertRedirect(route('vendor.products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Produit modifié',
            'status' => Product::STATUS_DRAFT,
        ]);
    }

    public function test_vendor_dashboard_and_catalog_pages_support_french_and_english(): void
    {
        [$user] = $this->makeVendor();

        $this->actingAs($user)
            ->withSession(['locale' => 'fr'])
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('Vue d’ensemble de votre activité')
            ->assertSee('Gérez vos boutiques et vos produits');

        $this->withSession(['locale' => 'en'])
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('Your store overview')
            ->assertSee('Manage your stores and products');
    }

    public function test_customers_cannot_open_vendor_catalog_routes(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($customer)
            ->get(route('vendor.stores.index'))
            ->assertForbidden();

        $this->get(route('vendor.products.index'))
            ->assertForbidden();
    }

    private function makeVendor(): array
    {
        $user = User::factory()->create();
        $user->assignRole('vendor');
        $vendor = Vendor::factory()->create([
            'user_id' => $user->id,
            'status' => Vendor::STATUS_ACTIVE,
        ]);

        return [$user, $vendor];
    }

    private function makeCategory(): Category
    {
        return Category::create([
            'name' => 'Alimentation',
            'slug' => 'alimentation',
            'is_active' => true,
        ]);
    }
}
