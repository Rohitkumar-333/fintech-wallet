<?php

namespace Database\Seeders;

use App\Modules\Products\Enums\ProductStatus;
use App\Modules\Products\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        Product::query()->firstOrCreate(
            ['name' => 'Wireless Headphones'],
            [
                'price' => '49.9900',
                'inventory_quantity' => 100,
                'reserved_quantity' => 0,
                'status' => ProductStatus::Active,
            ],
        );

        Product::query()->firstOrCreate(
            ['name' => 'USB-C Cable'],
            [
                'price' => '9.9900',
                'inventory_quantity' => 500,
                'reserved_quantity' => 0,
                'status' => ProductStatus::Active,
            ],
        );

        Product::query()->firstOrCreate(
            ['name' => 'Discontinued Item'],
            [
                'price' => '19.9900',
                'inventory_quantity' => 10,
                'reserved_quantity' => 0,
                'status' => ProductStatus::Inactive,
            ],
        );
    }
}
