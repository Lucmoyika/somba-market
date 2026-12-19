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

    public function test_local_marketplace_seeder_is_repeatable_and_demo_products_are_not_orderable(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('stores', 4);
        $this->assertSame(0, Product::query()->availableForPurchase()->count());
        $this->assertSame(16, Product::query()->where('is_demo', true)->count());

        foreach ([
            'somba-test-food',
            'somba-test-fashion',
            'somba-demo-pharmacy',
            'somba-demo-hardware',
        ] as $slug) {
            $category = Category::query()->where('slug', $slug)->firstOrFail();

            $this->assertSame(
                0,
                Product::query()
                    ->availableForPurchase()
                    ->where('category_id', $category->id)
                    ->count(),
                "Demo products in {$slug} must not be purchasable.",
            );
        }

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('stores', 4);
        $this->assertDatabaseCount('products', 16);
        $this->assertDatabaseCount('store_services', 2);
        $this->assertSame(4, \App\Models\Store::query()->where('is_demo', true)->count());
        $this->assertSame(4, \App\Models\Vendor::query()->where('is_demo', true)->count());
    }

    public function test_local_storefront_identifies_sample_catalog_data(): void
    {
        $this->withSession(['locale' => 'fr'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Environnement de test local : les boutiques, contacts, prix et stocks sont des exemples.');
    }
}
