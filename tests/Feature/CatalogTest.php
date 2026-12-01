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
            ->assertSee('Buy now')
            ->assertSee('name="buy_now" value="1"', false)
            ->assertDontSee('Selected total')
            ->assertDontSee('name="quantity"', false);
    }

    public function test_homepage_promotes_search_and_nearby_store_discovery(): void
    {
        $this->store->update([
            'city' => 'Goma',
            'address' => 'Avenue du Marché',
            'latitude' => '-1.6792000',
            'longitude' => '29.2228000',
        ]);

        $this->withSession(['locale' => 'en'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('What are you looking for today?')
            ->assertSee('name="q"', false)
            ->assertSee('Discover local stores')
            ->assertSee('Boutique réelle')
            ->assertSee('View store');
    }

    public function test_public_search_filters_products_and_shows_an_empty_state_without_demo_fallback(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get(route('home', ['q' => 'Produit réel']))
            ->assertOk()
            ->assertSee('Produit réel');

        $this->get(route('home', ['q' => 'Produit inexistant']))
            ->assertOk()
            ->assertSee('No products found')
            ->assertDontSee('Fresh produce basket')
            ->assertDontSee('Produit réel');
    }

    public function test_public_store_page_shows_approved_products_and_store_directions(): void
    {
        $this->store->update([
            'address' => 'Avenue du Marché',
            'city' => 'Goma',
            'latitude' => '-1.6792000',
            'longitude' => '29.2228000',
        ]);
        Product::create([
            'store_id' => $this->store->id,
            'category_id' => $this->category->id,
            'name' => 'Produit en brouillon',
            'slug' => 'produit-en-brouillon',
            'price' => 1000,
            'currency' => 'CDF',
            'stock' => 1,
            'is_demo' => false,
            'status' => Product::STATUS_DRAFT,
        ]);

        $this->withSession(['locale' => 'en'])
            ->get(route('stores.show', $this->store->slug))
            ->assertOk()
            ->assertSee('Boutique réelle')
            ->assertSee('Produit réel')
            ->assertSee('Avenue du Marché')
            ->assertSee('Get directions')
            ->assertDontSee('Produit en brouillon');
    }

    public function test_the_catalog_can_be_filtered_by_city(): void
    {
        $this->store->update(['city' => 'Goma']);
        $otherStore = Store::create([
            'vendor_id' => $this->store->vendor_id,
            'name' => 'Boutique de Bukavu',
            'slug' => 'boutique-de-bukavu',
            'city' => 'Bukavu',
            'status' => Store::STATUS_ACTIVE,
        ]);
        Product::create([
            'store_id' => $otherStore->id,
            'category_id' => $this->category->id,
            'name' => 'Produit de Bukavu',
            'slug' => 'produit-de-bukavu',
            'price' => 1500,
            'currency' => 'CDF',
            'stock' => 3,
            'is_demo' => false,
            'status' => Product::STATUS_ACTIVE,
        ]);

        $this->withSession(['locale' => 'fr'])
            ->get(route('home', ['city' => 'Goma']))
            ->assertOk()
            ->assertSee('Produit réel')
            ->assertDontSee('Produit de Bukavu')
            ->assertSee('Filtrer par ville')
            ->assertSee('Goma');
    }

    public function test_location_search_saves_coordinates_and_orders_products_by_nearest_store(): void
    {
        $this->store->update([
            'latitude' => 10,
            'longitude' => 10,
        ]);
        $closerStore = Store::create([
            'vendor_id' => $this->store->vendor_id,
            'name' => 'Boutique proche',
            'slug' => 'boutique-proche',
            'city' => 'Goma',
            'latitude' => 1,
            'longitude' => 0,
            'status' => Store::STATUS_ACTIVE,
        ]);
        Product::create([
            'store_id' => $closerStore->id,
            'category_id' => $this->category->id,
            'name' => 'Produit proche',
            'slug' => 'produit-proche',
            'price' => 1500,
            'currency' => 'CDF',
            'stock' => 3,
            'is_demo' => false,
            'status' => Product::STATUS_ACTIVE,
        ]);

        $this->withSession(['locale' => 'fr'])
            ->post(route('catalog.location.store'), [
                'latitude' => 0,
                'longitude' => 0,
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHas('catalog_location', [
                'latitude' => 0.0,
                'longitude' => 0.0,
            ]);

        $response = $this->get(route('home'))
            ->assertOk()
            ->assertSee('Utiliser ma position')
            ->assertSee('Effacer ma position')
            ->assertSee('Triés par distance')
            ->assertSee('111,2 km de vous');

        $content = $response->getContent();
        $closerProductPosition = strpos($content, 'Produit proche');
        $fartherProductPosition = strpos($content, 'Produit réel');

        $this->assertNotFalse($closerProductPosition);
        $this->assertNotFalse($fartherProductPosition);
        $this->assertLessThan($fartherProductPosition, $closerProductPosition);
    }

    public function test_location_search_rejects_coordinates_outside_valid_ranges(): void
    {
        $this->post(route('catalog.location.store'), [
            'latitude' => 91,
            'longitude' => 181,
        ])->assertSessionHasErrors(['latitude', 'longitude']);
    }

    public function test_featured_products_appear_in_their_own_section_before_regular_products(): void
    {
        $featuredProduct = Product::query()->where('slug', 'produit-reel')->firstOrFail();
        $featuredProduct->update(['is_featured' => true]);

        Product::create([
            'store_id' => $this->store->id,
            'category_id' => $this->category->id,
            'name' => 'Nouveau produit',
            'slug' => 'nouveau-produit',
            'price' => 1200,
            'currency' => 'CDF',
            'stock' => 4,
            'is_demo' => false,
            'status' => Product::STATUS_ACTIVE,
        ]);

        $response = $this->withSession(['locale' => 'en'])
            ->get(route('home'))->assertOk()
            ->assertSee('Featured products')
            ->assertSee('Handpicked local products, shown first.')
            ->assertSee('Featured')
            ->assertSee('Remove from favorites');

        $content = $response->getContent();
        $featuredSectionPosition = strpos($content, 'Featured products');
        $featuredProductPosition = strpos($content, 'Produit réel', $featuredSectionPosition);
        $regularSectionPosition = strpos($content, 'More products', $featuredProductPosition);
        $regularProductPosition = strpos($content, 'Nouveau produit', $regularSectionPosition);

        $this->assertNotFalse($featuredSectionPosition);
        $this->assertNotFalse($featuredProductPosition);
        $this->assertNotFalse($regularSectionPosition);
        $this->assertNotFalse($regularProductPosition);
        $this->assertLessThan($regularProductPosition, $featuredProductPosition);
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
            ->assertDontSee('Total sélectionné')
            ->assertDontSee('name="quantity"', false);

        $this->withSession([
            'locale' => 'fr',
            'cart' => [Product::query()->where('slug', 'produit-reel')->value('id') => 1],
        ])
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Total de la ligne')
            ->assertSee('Sous-total')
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
