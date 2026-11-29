<?php

return [
    'required' => 'The :attribute field is required.',
    'string' => 'The :attribute must be a string.',
    'email' => 'The :attribute must be a valid email address.',
    'url' => 'The :attribute must be a valid URL.',
    'numeric' => 'The :attribute must be a number.',
    'integer' => 'The :attribute must be an integer.',
    'min' => [
        'numeric' => 'The :attribute must be at least :min.',
    ],
    'max' => [
        'string' => 'The :attribute may not be greater than :max characters.',
    ],
    'exists' => 'The selected :attribute is invalid.',
    'unique' => 'The :attribute has already been taken.',
    'attributes' => [
        'name' => 'name',
        'description' => 'description',
        'phone' => 'phone number',
        'email' => 'email address',
        'address' => 'address',
        'city' => 'city',
        'province' => 'province',
        'store_id' => 'store',
        'category_id' => 'category',
        'sku' => 'SKU',
        'price' => 'price',
        'stock' => 'stock quantity',
        'image_url' => 'product image URL',
    ],
];
