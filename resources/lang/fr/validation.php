<?php

return [
    'required' => 'Le champ :attribute est obligatoire.',
    'string' => 'Le champ :attribute doit être une chaîne de caractères.',
    'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
    'url' => 'Le champ :attribute doit être une URL valide.',
    'numeric' => 'Le champ :attribute doit être un nombre.',
    'integer' => 'Le champ :attribute doit être un nombre entier.',
    'min' => [
        'numeric' => 'Le champ :attribute doit être supérieur ou égal à :min.',
    ],
    'max' => [
        'string' => 'Le champ :attribute ne peut pas dépasser :max caractères.',
    ],
    'exists' => 'La valeur sélectionnée pour :attribute est invalide.',
    'unique' => 'Cette valeur pour :attribute est déjà utilisée.',
    'attributes' => [
        'name' => 'nom',
        'description' => 'description',
        'phone' => 'numéro de téléphone',
        'email' => 'adresse e-mail',
        'address' => 'adresse',
        'city' => 'ville',
        'province' => 'province',
        'store_id' => 'boutique',
        'category_id' => 'catégorie',
        'sku' => 'référence SKU',
        'price' => 'prix',
        'stock' => 'quantité en stock',
        'image_url' => 'URL de l’image du produit',
    ],
];
