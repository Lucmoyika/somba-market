<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Contracts\View\View;

class CatalogController extends Controller
{
    public function index(): View
    {
        $products = Product::query()
            ->where('status', Product::STATUS_ACTIVE)
            ->where('is_demo', false)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->whereHas('store', function ($query) {
                $query->where('status', 'active')
                    ->whereHas('vendor', fn ($vendorQuery) => $vendorQuery->where('status', 'active'));
            })
            ->with(['category:id,name', 'store:id,name'])
            ->latest()
            ->take(8)
            ->get()
            ->map(fn (Product $product) => [
                'name' => $product->name,
                'slug' => $product->slug,
                'category' => $product->category->name,
                'vendor' => $product->store->name,
                'price' => $product->price,
                'currency' => $product->currency,
                'stock' => $product->stock,
                'image' => $product->image_url,
                'alt' => $product->name,
                'is_demo' => $product->is_demo,
            ])
            ->all();

        if ($products === []) {
            $products = $this->demoProducts();
        }

        $categories = collect($products)
            ->pluck('category')
            ->unique()
            ->sort()
            ->prepend('Tout')
            ->values()
            ->all();

        $hasDemoProducts = collect($products)->contains('is_demo', true);

        return view('welcome', compact('categories', 'products', 'hasDemoProducts'));
    }

    private function demoProducts(): array
    {
        return [
            [
                'name' => 'Panier de produits frais',
                'slug' => null,
                'category' => 'Alimentation',
                'vendor' => 'Exemple de boutique',
                'price' => '18500.00',
                'currency' => 'CDF',
                'stock' => 20,
                'image' => 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=900&q=85',
                'alt' => 'Légumes frais et colorés',
                'is_demo' => true,
            ],
            [
                'name' => 'Café fraîchement moulu',
                'slug' => null,
                'category' => 'Alimentation',
                'vendor' => 'Exemple de boutique',
                'price' => '12000.00',
                'currency' => 'CDF',
                'stock' => 15,
                'image' => 'https://images.unsplash.com/photo-1445116572660-236099ec97a0?auto=format&fit=crop&w=900&q=85',
                'alt' => 'Tasse de café fraîchement préparé',
                'is_demo' => true,
            ],
            [
                'name' => 'Pain artisanal',
                'slug' => null,
                'category' => 'Alimentation',
                'vendor' => 'Exemple de boutique',
                'price' => '4500.00',
                'currency' => 'CDF',
                'stock' => 12,
                'image' => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?auto=format&fit=crop&w=900&q=85',
                'alt' => 'Pain artisanal tout juste sorti du four',
                'is_demo' => true,
            ],
            [
                'name' => 'Sac à dos urbain',
                'slug' => null,
                'category' => 'Mode',
                'vendor' => 'Exemple de boutique',
                'price' => '32000.00',
                'currency' => 'CDF',
                'stock' => 8,
                'image' => 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=85',
                'alt' => 'Sac à dos pour la ville',
                'is_demo' => true,
            ],
            [
                'name' => 'Baskets du quotidien',
                'slug' => null,
                'category' => 'Mode',
                'vendor' => 'Exemple de boutique',
                'price' => '48000.00',
                'currency' => 'CDF',
                'stock' => 6,
                'image' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=900&q=85',
                'alt' => 'Baskets rouges',
                'is_demo' => true,
            ],
            [
                'name' => 'Casque audio sans fil',
                'slug' => null,
                'category' => 'Électronique',
                'vendor' => 'Exemple de boutique',
                'price' => '67500.00',
                'currency' => 'CDF',
                'stock' => 5,
                'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=900&q=85',
                'alt' => 'Casque audio sans fil',
                'is_demo' => true,
            ],
            [
                'name' => 'Lampe de table',
                'slug' => null,
                'category' => 'Maison',
                'vendor' => 'Exemple de boutique',
                'price' => '27000.00',
                'currency' => 'CDF',
                'stock' => 9,
                'image' => 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=900&q=85',
                'alt' => 'Lampe de table pour la maison',
                'is_demo' => true,
            ],
            [
                'name' => 'Montre minimaliste',
                'slug' => null,
                'category' => 'Mode',
                'vendor' => 'Exemple de boutique',
                'price' => '55000.00',
                'currency' => 'CDF',
                'stock' => 4,
                'image' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=85',
                'alt' => 'Montre-bracelet minimaliste',
                'is_demo' => true,
            ],
        ];
    }

    public function show(string $slug): View
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('status', Product::STATUS_ACTIVE)
            ->where('is_demo', false)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->whereHas('store', function ($query) {
                $query->where('status', 'active')
                    ->whereHas('vendor', fn ($vendorQuery) => $vendorQuery->where('status', 'active'));
            })
            ->with(['category:id,name', 'store:id,name,description,city'])
            ->firstOrFail();

        return view('products.show', compact('product'));
    }
}
