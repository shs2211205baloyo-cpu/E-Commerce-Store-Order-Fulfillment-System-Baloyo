<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Books & Stationery',
            'Clothing & Accessories',
            'Electronics',
            'Food & Grocery',
            'Health & Beauty',
            'Home & Kitchen',
            'Motorcycle Parts',
            'Sports & Outdoors',
            'Toys & Games',
        ] as $categoryName) {
            Category::query()->firstOrCreate([
                'category_name' => $categoryName,
            ]);
        }
    }
}
