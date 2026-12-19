<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ServiceCategory;
use App\Models\Store;
use App\Models\StoreService;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MarketplaceDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $categories = [
            'food' => Category::updateOrCreate(
                ['slug' => 'somba-test-food'],
                ['name' => 'Alimentation', 'description' => 'Produits alimentaires locaux.', 'is_active' => true]
            ),
            'fashion' => Category::updateOrCreate(
                ['slug' => 'somba-test-fashion'],
                ['name' => 'Mode', 'description' => 'Vêtements et accessoires.', 'is_active' => true]
            ),
            'pharmacy' => Category::updateOrCreate(
                ['slug' => 'somba-demo-pharmacy'],
                ['name' => 'Pharmacie', 'description' => 'Produits de santé et de premiers soins.', 'is_active' => true]
            ),
            'hardware' => Category::updateOrCreate(
                ['slug' => 'somba-demo-hardware'],
                ['name' => 'Quincaillerie', 'description' => 'Outils et matériel pour la maison.', 'is_active' => true]
            ),
        ];

        $stores = [
            'food' => Store::updateOrCreate(
                ['slug' => 'somba-test-store'],
                [
                    'vendor_id' => Vendor::whereHas('user', fn ($query) => $query->where('email', 'vendor@example.com'))->value('id'),
                    'name' => 'Épicerie du Lac',
                    'description' => 'Épicerie de démonstration proposant des produits du quotidien à Goma.',
                    'phone' => '+243000000001',
                    'email' => 'epicerie@somba-market.test',
                    'address' => 'Avenue du Marché',
                    'city' => 'Goma',
                    'province' => 'Nord-Kivu',
                    'latitude' => -1.6792,
                    'longitude' => 29.2228,
                    'status' => Store::STATUS_ACTIVE,
                    'is_demo' => true,
                ]
            ),
            'fashion' => $this->createStore(
                'vendor.mode@somba-market.test',
                'Vendeur Mode Démo',
                'Boutique Nyiragongo',
                'boutique-nyiragongo',
                'Vêtements et accessoires de démonstration à Goma.',
                '+243000000002',
                'mode@somba-market.test',
                'Avenue des Volcans',
                -1.6752,
                29.2188
            ),
            'pharmacy' => $this->createStore(
                'vendor.pharmacie@somba-market.test',
                'Vendeur Pharmacie Démo',
                'Pharmacie du Centre',
                'pharmacie-du-centre',
                'Produits de santé et articles de premiers soins de démonstration.',
                '+243000000003',
                'pharmacie@somba-market.test',
                'Boulevard Kanyamuhanga',
                -1.6782,
                29.2208
            ),
            'hardware' => $this->createStore(
                'vendor.quincaillerie@somba-market.test',
                'Vendeur Quincaillerie Démo',
                'Quincaillerie Virunga',
                'quincaillerie-virunga',
                'Outils et fournitures pour les travaux de la maison.',
                '+243000000004',
                'quincaillerie@somba-market.test',
                'Avenue de la Paix',
                -1.6812,
                29.2248
            ),
        ];

        $products = [
            ['category' => 'food', 'store' => 'food', 'name' => 'Haricots rouges du Kivu 1 kg', 'slug' => 'somba-demo-kivu-beans', 'sku' => 'SM-FOOD-003', 'price' => 5500, 'stock' => 30, 'image' => 'photo-1518977676601-b53f82aba655?auto=format&fit=crop&w=900&q=85', 'description' => 'Haricots secs conditionnés en sachet de 1 kg.'],
            ['category' => 'food', 'store' => 'food', 'name' => 'Farine de manioc 2 kg', 'slug' => 'somba-demo-cassava-flour', 'sku' => 'SM-FOOD-004', 'price' => 4000, 'stock' => 35, 'image' => 'photo-1627485937980-221c88ac04f9?auto=format&fit=crop&w=900&q=85', 'description' => 'Farine de manioc en paquet de 2 kg.'],
            ['category' => 'fashion', 'store' => 'fashion', 'name' => 'Chemise en coton classique', 'slug' => 'somba-demo-cotton-shirt', 'sku' => 'SM-MODE-002', 'price' => 28000, 'stock' => 12, 'image' => 'photo-1598033129183-c4f50c736f10?auto=format&fit=crop&w=900&q=85', 'description' => 'Chemise à manches longues, coupe classique.'],
            ['category' => 'fashion', 'store' => 'fashion', 'name' => 'Robe imprimée légère', 'slug' => 'somba-demo-print-dress', 'sku' => 'SM-MODE-003', 'price' => 42000, 'stock' => 8, 'image' => 'photo-1595777457583-95e059d581b8?auto=format&fit=crop&w=900&q=85', 'description' => 'Robe légère à motif, disponible en plusieurs tailles.'],
            ['category' => 'fashion', 'store' => 'fashion', 'name' => 'Sandales en cuir', 'slug' => 'somba-demo-leather-sandals', 'sku' => 'SM-MODE-004', 'price' => 25000, 'stock' => 10, 'image' => 'photo-1543163521-1bf539c55dd2?auto=format&fit=crop&w=900&q=85', 'description' => 'Sandales confortables en cuir, pointures variées.'],
            ['category' => 'pharmacy', 'store' => 'pharmacy', 'name' => 'Paracétamol 500 mg - boîte de 10', 'slug' => 'somba-demo-paracetamol-500', 'sku' => 'SM-PHAR-001', 'price' => 5000, 'stock' => 20, 'image' => 'photo-1603398938378-e54eab446dde?auto=format&fit=crop&w=900&q=85', 'description' => 'Médicament : respecter la notice et demander conseil à un professionnel de santé.'],
            ['category' => 'pharmacy', 'store' => 'pharmacy', 'name' => 'Compresses stériles - paquet de 10', 'slug' => 'somba-demo-sterile-gauze', 'sku' => 'SM-PHAR-002', 'price' => 7000, 'stock' => 18, 'image' => 'photo-1584820927498-cfe5211fd8bf?auto=format&fit=crop&w=900&q=85', 'description' => 'Compresses stériles emballées individuellement.'],
            ['category' => 'pharmacy', 'store' => 'pharmacy', 'name' => 'Solution antiseptique 125 ml', 'slug' => 'somba-demo-antiseptic', 'sku' => 'SM-PHAR-003', 'price' => 8500, 'stock' => 15, 'image' => 'photo-1603398938378-e54eab446dde?auto=format&fit=crop&w=900&q=85', 'description' => 'Solution antiseptique de démonstration; suivre les indications de l’emballage.'],
            ['category' => 'pharmacy', 'store' => 'pharmacy', 'name' => 'Thermomètre digital', 'slug' => 'somba-demo-digital-thermometer', 'sku' => 'SM-PHAR-004', 'price' => 15000, 'stock' => 9, 'image' => 'photo-1584634731339-252c581abfc5?auto=format&fit=crop&w=900&q=85', 'description' => 'Thermomètre digital pour usage domestique.'],
            ['category' => 'hardware', 'store' => 'hardware', 'name' => 'Marteau de menuisier 500 g', 'slug' => 'somba-demo-hammer', 'sku' => 'SM-QUIN-001', 'price' => 18000, 'stock' => 14, 'image' => 'photo-1504148455328-c376907d081c?auto=format&fit=crop&w=900&q=85', 'description' => 'Marteau polyvalent avec manche ergonomique.'],
            ['category' => 'hardware', 'store' => 'hardware', 'name' => 'Jeu de tournevis - 6 pièces', 'slug' => 'somba-demo-screwdriver-set', 'sku' => 'SM-QUIN-002', 'price' => 22000, 'stock' => 11, 'image' => 'photo-1581147036324-c1c89c2c8b5c?auto=format&fit=crop&w=900&q=85', 'description' => 'Jeu de tournevis plats et cruciformes pour réparations courantes.'],
            ['category' => 'hardware', 'store' => 'hardware', 'name' => 'Rallonge électrique 5 m', 'slug' => 'somba-demo-extension-cord', 'sku' => 'SM-QUIN-003', 'price' => 20000, 'stock' => 16, 'image' => 'photo-1558618666-fcd25c85cd64?auto=format&fit=crop&w=900&q=85', 'description' => 'Rallonge électrique de 5 mètres pour usage domestique.'],
            ['category' => 'hardware', 'store' => 'hardware', 'name' => 'Peinture blanche 4 litres', 'slug' => 'somba-demo-white-paint', 'sku' => 'SM-QUIN-004', 'price' => 36000, 'stock' => 7, 'image' => 'photo-1562259949-e8e7689d7828?auto=format&fit=crop&w=900&q=85', 'description' => 'Peinture blanche intérieure, pot de 4 litres.'],
        ];

        Product::whereIn('slug', [
            'somba-test-fresh-basket',
            'somba-test-kivu-coffee',
            'somba-test-urban-backpack',
        ])->get()->each(function (Product $product): void {
            $product->update([
                'name' => match ($product->slug) {
                    'somba-test-fresh-basket' => 'Panier de produits frais de saison',
                    'somba-test-kivu-coffee' => 'Café moulu du Kivu 250 g',
                    'somba-test-urban-backpack' => 'Sac à dos urbain',
                },
                'description' => 'Produit de démonstration pour tester le catalogue et le parcours de commande.',
                    'is_demo' => true,
            ]);
        });

        foreach ($products as $product) {
            Product::updateOrCreate(
                ['slug' => $product['slug']],
                [
                    'store_id' => $stores[$product['store']]->id,
                    'category_id' => $categories[$product['category']]->id,
                    'name' => $product['name'],
                    'description' => $product['description'],
                    'sku' => $product['sku'],
                    'price' => $product['price'],
                    'currency' => 'CDF',
                    'stock' => $product['stock'],
                    'image_url' => 'https://images.unsplash.com/'.$product['image'],
                    'is_demo' => true,
                    'is_featured' => false,
                    'status' => Product::STATUS_ACTIVE,
                ]
            );
        }

        foreach ([
            [
                'store' => 'fashion',
                'category' => 'artisanat-et-couture',
                'name' => 'Démo - Retouches de vêtements',
                'slug' => 'demo-clothing-alterations',
                'description' => 'Service de démonstration : demandez des retouches simples et convenez des détails directement avec la boutique.',
            ],
            [
                'store' => 'hardware',
                'category' => 'construction-et-renovation',
                'name' => 'Démo - Conseils pour petits travaux',
                'slug' => 'demo-home-repair-advice',
                'description' => 'Service de démonstration : décrivez votre petit projet et la boutique vous contactera pour confirmer la disponibilité.',
            ],
        ] as $service) {
            StoreService::updateOrCreate(
                ['slug' => $service['slug']],
                [
                    'store_id' => $stores[$service['store']]->id,
                    'category_id' => ServiceCategory::query()->where('slug', $service['category'])->value('id'),
                    'name' => $service['name'],
                    'description' => $service['description'],
                    'price' => null,
                    'currency' => 'CDF',
                    'duration_minutes' => null,
                    'status' => StoreService::STATUS_ACTIVE,
                ]
            );
        }

        $customer = User::firstOrCreate(
            ['email' => 'client.demo@somba-market.test'],
            [
                'name' => 'Aline Mukendi',
                'password' => Hash::make('ClientTest2026!'),
                'email_verified_at' => now(),
            ]
        );

        if (! $customer->hasRole('customer')) {
            $customer->assignRole('customer');
        }
    }

    private function createStore(
        string $email,
        string $vendorName,
        string $storeName,
        string $slug,
        string $description,
        string $phone,
        string $storeEmail,
        string $address,
        float $latitude,
        float $longitude
    ): Store {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $vendorName,
                'password' => Hash::make('VendorTest2026!'),
                'email_verified_at' => now(),
            ]
        );

        if (! $user->hasRole('vendor')) {
            $user->assignRole('vendor');
        }

        $vendor = Vendor::updateOrCreate(
            ['user_id' => $user->id],
            [
                'name' => $vendorName,
                'slug' => $slug,
                'description' => $description,
                'phone' => $phone,
                'email' => $email,
                'status' => Vendor::STATUS_ACTIVE,
                'is_demo' => true,
            ]
        );

        return Store::updateOrCreate(
            ['slug' => $slug],
            [
                'vendor_id' => $vendor->id,
                'name' => $storeName,
                'description' => $description,
                'phone' => $phone,
                'email' => $storeEmail,
                'address' => $address,
                'city' => 'Goma',
                'province' => 'Nord-Kivu',
                'latitude' => $latitude,
                'longitude' => $longitude,
                'status' => Store::STATUS_ACTIVE,
                'is_demo' => true,
            ]
        );
    }
}
