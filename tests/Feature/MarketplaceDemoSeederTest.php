<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_marketplace_seeder_is_repeatable_and_creates_four_orderable_products_per_shop_category(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('stores', 4);
        $this->assertSame(16, Product::query()->availableForPurchase()->count());

        foreach ([
            'somba-test-food',
            'somba-test-fashion',
            'somba-demo-pharmacy',
            'somba-demo-hardware',
        ] as $slug) {
            $category = Category::query()->where('slug', $slug)->firstOrFail();

            $this->assertSame(
                4,
                Product::query()
                    ->availableForPurchase()
                    ->where('category_id', $category->id)
                    ->count(),
                "Expected four purchasable sample products in {$slug}.",
            );
        }

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('stores', 4);
        $this->assertDatabaseCount('products', 16);
        $this->assertDatabaseCount('store_services', 2);
    }

    public function test_local_storefront_identifies_sample_catalog_data(): void
    {
        $this->withSession(['locale' => 'fr'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Environnement de test local : les boutiques, contacts, prix et stocks sont des exemples.');
    }
}
