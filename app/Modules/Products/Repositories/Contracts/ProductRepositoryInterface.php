<?php

namespace App\Modules\Products\Repositories\Contracts;

use App\Modules\Products\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ProductRepositoryInterface
{
    public function paginateActive(int $perPage = 15): LengthAwarePaginator;

    public function lockManyForUpdate(array $productIds): Collection;

    public function decrementInventory(Product $product, int $quantity): Product;
}
