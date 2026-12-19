<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class VendorDemoSeeder extends Seeder
{
    /**
     * Seed a demo vendor account for local access to vendor features.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $adminUser = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin Demo',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        if (! $adminUser->hasRole('admin')) {
            $adminUser->assignRole('admin');
        }

        $vendorUser = User::firstOrCreate(
            ['email' => 'vendor@example.com'],
            [
                'name' => 'Vendor Demo',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        if (! $vendorUser->hasRole('vendor')) {
            $vendorUser->assignRole('vendor');
        }

        $vendor = Vendor::updateOrCreate(
            ['user_id' => $vendorUser->id],
            [
                'name' => 'Demo Vendor',
                'slug' => 'demo-vendor',
                'description' => 'Compte de démonstration pour les fonctionnalités Vendor.',
                'phone' => '+243000000000',
                'email' => 'vendor@example.com',
                'status' => Vendor::STATUS_ACTIVE,
                'is_demo' => true,
            ]
        );

        $store = Store::updateOrCreate(
            ['slug' => 'somba-test-store'],
            [
                'vendor_id' => $vendor->id,
                'name' => 'Boutique de test - Goma',
                'description' => 'Boutique locale de test pour parcourir le catalogue et vérifier le parcours de commande.',
                'phone' => '+243000000000',
                'email' => 'vendor@example.com',
                'address' => 'Avenue du Marche',
                'city' => 'Goma',
                'province' => 'Nord-Kivu',
                'latitude' => -1.6792,
                'longitude' => 29.2228,
                'status' => Store::STATUS_ACTIVE,
                'is_demo' => true,
            ]
        );

        $foodCategory = Category::firstOrCreate(
            ['slug' => 'somba-test-food'],
            ['name' => 'Alimentation (test)', 'is_active' => true]
        );
        $fashionCategory = Category::firstOrCreate(
            ['slug' => 'somba-test-fashion'],
            ['name' => 'Mode (test)', 'is_active' => true]
        );

        $products = [
            [
                'category_id' => $foodCategory->id,
                'name' => 'TEST - Panier de produits frais',
                'slug' => 'somba-test-fresh-basket',
                'sku' => 'SM-TEST-FOOD-001',
                'price' => '18500.00',
                'stock' => 25,
                'image_url' => 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=900&q=85',
                'is_featured' => true,
            ],
            [
                'category_id' => $foodCategory->id,
                'name' => 'TEST - Cafe moulu du Kivu 250 g',
                'slug' => 'somba-test-kivu-coffee',
                'sku' => 'SM-TEST-FOOD-002',
                'price' => '12000.00',
                'stock' => 20,
                'image_url' => 'https://images.unsplash.com/photo-1445116572660-236099ec97a0?auto=format&fit=crop&w=900&q=85',
                'is_featured' => false,
            ],
            [
                'category_id' => $fashionCategory->id,
                'name' => 'TEST - Sac a dos urbain',
                'slug' => 'somba-test-urban-backpack',
                'sku' => 'SM-TEST-FASHION-001',
                'price' => '32000.00',
                'stock' => 10,
                'image_url' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=85',
                'is_featured' => false,
            ],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(
                ['slug' => $product['slug']],
                [
                    ...$product,
                    'store_id' => $store->id,
                    'description' => 'Article de test pour valider l ajout au panier et la commande.',
                    'currency' => 'CDF',
                    'is_demo' => true,
                    'status' => Product::STATUS_ACTIVE,
                ]
            );
        }
    }
}
