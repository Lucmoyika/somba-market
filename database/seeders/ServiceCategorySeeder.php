<?php

namespace Database\Seeders;

use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ServiceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Maison et travaux' => ['Électricité', 'Plomberie', 'Construction et rénovation', 'Entretien et nettoyage'],
            'Informatique et numérique' => ['Réparation informatique et téléphones', 'Développement web et design'],
            'Automobile et transport' => ['Mécanique automobile', 'Moto et dépannage', 'Transport et déménagement'],
            'Événementiel' => ['Photographie et vidéo', 'Organisation et location événementielle', 'Traiteur et restauration'],
            'Services personnels et professionnels' => ['Beauté et bien-être', 'Éducation et formation', 'Services aux entreprises'],
            'Habitat et proximité' => ['Immobilier et hébergement', 'Agriculture et artisanat', 'Artisanat et couture', 'Services administratifs'],
        ];

        foreach ($categories as $parentName => $children) {
            $parent = ServiceCategory::updateOrCreate(
                ['slug' => Str::slug($parentName)],
                ['name' => $parentName, 'is_active' => true, 'sort_order' => 0],
            );

            foreach ($children as $index => $childName) {
                ServiceCategory::updateOrCreate(
                    ['slug' => Str::slug($childName)],
                    [
                        'parent_id' => $parent->id,
                        'name' => $childName,
                        'is_active' => true,
                        'sort_order' => $index + 1,
                    ],
                );
            }
        }
    }
}
