<?php

namespace App\Modules\Products\Services;

use App\Modules\Products\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository,
    ) {}

    public function listActive(int $perPage = 15): LengthAwarePaginator
    {
        return $this->productRepository->paginateActive($perPage);
    }
}
