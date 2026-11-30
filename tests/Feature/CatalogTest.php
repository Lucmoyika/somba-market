<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $vendorUser = User::factory()->create();
        $vendorUser->assignRole('vendor');
        $vendor = Vendor::factory()->create([
            'user_id' => $vendorUser->id,
            'status' => Vendor::STATUS_ACTIVE,
        ]);
        $this->store = Store::create([
            'vendor_id' => $vendor->id,
            'name' => 'Boutique réelle',
            'slug' => 'boutique-reelle',
            'status' => Store::STATUS_ACTIVE,
        ]);
        $this->category = Category::create([
            'name' => 'Alimentation',
            'slug' => 'alimentation',
            'is_active' => true,
        ]);

        Product::create([
            'store_id' => $this->store->id,
            'category_id' => $this->category->id,
            'name' => 'Produit réel',
            'slug' => 'produit-reel',
            'price' => 1000,
            'currency' => 'CDF',
            'stock' => 5,
            'is_demo' => false,
            'status' => Product::STATUS_ACTIVE,
        ]);
    }

    public function test_a_published_product_has_a_public_detail_page(): void
    {
        $this->get(route('products.show', 'produit-reel'))
            ->assertOk()
            ->assertSee('Produit réel')
            ->assertSee('Boutique réelle');
    }

    public function test_the_public_navigation_preview_shows_products_from_the_session_cart(): void
    {
        $product = Product::query()->where('slug', 'produit-reel')->firstOrFail();

        $this->withSession([
            'locale' => 'en',
            'cart' => [$product->id => 2],
        ])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Open cart preview')
            ->assertSee('View cart')
            ->assertSee('2 ×')
            ->assertSee('Add to favorites');
    }

    public function test_category_carousel_uses_product_images_and_accepts_a_category_filter(): void
    {
        Product::query()->where('slug', 'produit-reel')->update([
            'image_url' => 'https://example.test/category.jpg',
        ]);

        $this->withSession(['locale' => 'en'])
            ->get(route('home', ['category' => 'alimentation']))
            ->assertOk()
            ->assertSee('https://example.test/category.jpg', false)
            ->assertSee('Products in Alimentation')
            ->assertSee('Previous categories')
            ->assertSee('Selected total')
            ->assertSee('Buy now')
            ->assertSee('name="quantity"', false)
            ->assertSee('name="buy_now" value="1"', false);
    }

    public function test_public_catalog_and_product_details_support_french_and_english(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Shop')
            ->assertSee('Finds you don’t want to miss')
            ->assertSee('Buy now')
            ->assertSee('FR')
            ->assertSee('EN');

        $this->withSession(['locale' => 'fr'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Acheter maintenant')
            ->assertSee('Total sélectionné')
            ->assertSee('Diminuer la quantité')
            ->assertSee('Augmenter la quantité');

        $this->get(route('products.show', 'produit-reel'))
            ->assertOk()
            ->assertSee('Retour à la boutique')
            ->assertSee('Vendu par')
            ->assertSee('Parcourir par catégorie')
            ->assertSee('FR')
            ->assertSee('EN');
    }

    public function test_demo_homepage_content_is_translated_with_the_selected_locale(): void
    {
        Product::query()->delete();

        $this->withSession(['locale' => 'en'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Fresh produce basket')
            ->assertSee('Buy now')
            ->assertSee('Demo products cannot be purchased.')
            ->assertSee('Demo catalog.');

        $this->withSession(['locale' => 'fr'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Panier de produits frais')
            ->assertSee('Acheter maintenant')
            ->assertSee('Les produits de démonstration ne peuvent pas être achetés.')
            ->assertSee('Catalogue de démonstration.');
    }

    public function test_the_homepage_prefers_real_products_to_visual_demo_examples(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Produit réel')
            ->assertDontSee('Panier de produits frais')
            ->assertDontSee('Catalogue de démonstration');
    }

    public function test_draft_products_are_not_publicly_visible(): void
    {
        $product = Product::query()->where('slug', 'produit-reel')->firstOrFail();
        $product->update(['status' => Product::STATUS_DRAFT]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Produit réel');

        $this->get(route('products.show', $product->slug))
            ->assertNotFound();
    }

    public function test_a_vendor_can_only_manage_products_from_their_own_stores(): void
    {
        $ownerStore = $this->store;
        $product = Product::query()->where('slug', 'produit-reel')->firstOrFail();

        $otherVendorUser = User::factory()->create();
        $otherVendorUser->assignRole('vendor');
        Vendor::factory()->create([
            'user_id' => $otherVendorUser->id,
            'status' => Vendor::STATUS_ACTIVE,
        ]);

        $this->assertTrue(Gate::forUser($ownerStore->vendor->user)->allows('update', $ownerStore));
        $this->assertFalse(Gate::forUser($otherVendorUser)->allows('update', $ownerStore));
        $this->assertTrue(Gate::forUser($ownerStore->vendor->user)->allows('update', $product));
        $this->assertFalse(Gate::forUser($otherVendorUser)->allows('update', $product));
    }
}
