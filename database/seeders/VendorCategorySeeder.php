<?php

namespace Database\Seeders;

use App\Models\VendorCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class VendorCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('vendor_categories', []) as $category) {
            VendorCategory::query()->updateOrCreate(
                ['name' => $category['name']],
                [
                    'slug' => $category['slug'] ?? Str::slug($category['name']),
                    'sort_order' => $category['sort_order'],
                    'field_schema' => $category['field_schema'],
                ],
            );
        }
    }
}
