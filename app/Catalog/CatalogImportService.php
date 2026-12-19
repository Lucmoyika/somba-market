<?php

namespace App\Catalog;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

class CatalogImportService
{
    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array{row_number: int, data: array<string, mixed>, errors: array<int, string>}>
     */
    public function inspect(array $rows): array
    {
        $seenSlugs = [];

        foreach ($rows as &$row) {
            $data = $row['data'];
            $data['slug'] = $data['slug'] !== '' ? $data['slug'] : Str::slug($data['name']);
            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:255'],
                'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
                'description' => ['required', 'string', 'max:5000'],
                'sku' => ['nullable', 'string', 'max:120'],
                'price' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
                'currency' => ['required', 'in:CDF,USD'],
                'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
                'category_slug' => ['required', 'string', 'max:120'],
            ]);
            $errors = $validator->errors()->all();

            if ($data['category_slug'] !== ''
                && ! Category::query()->where('slug', $data['category_slug'])->where('is_active', true)->exists()) {
                $errors[] = __('The selected category does not exist or is inactive.');
            }

            if ($data['slug'] !== '') {
                if (isset($seenSlugs[$data['slug']]) || Product::query()->where('slug', $data['slug'])->exists()) {
                    $errors[] = __('The product slug is already in use.');
                }
                $seenSlugs[$data['slug']] = true;
            }

            $row['data'] = $data;
            $row['errors'] = array_values(array_unique($errors));
        }
        unset($row);

        return $rows;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function hasErrors(array $rows): bool
    {
        foreach ($rows as $row) {
            if (($row['errors'] ?? []) !== []) {
                return true;
            }
        }

        return false;
    }
}
