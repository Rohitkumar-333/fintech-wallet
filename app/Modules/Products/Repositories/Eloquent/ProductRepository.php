<?php

namespace App\Modules\Products\Repositories\Eloquent;

use App\Modules\Products\Enums\ProductStatus;
use App\Modules\Products\Exceptions\InsufficientInventoryException;
use App\Modules\Products\Models\Product;
use App\Modules\Products\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;

class ProductRepository implements ProductRepositoryInterface
{
    public function paginateActive(int $perPage = 15): LengthAwarePaginator
    {
        return Product::query()
            ->where('status', ProductStatus::Active)
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function lockManyForUpdate(array $productIds): Collection
    {
        $sortedIds = collect($productIds)->unique()->sort()->values()->all();

        if ($sortedIds === []) {
            return collect();
        }

        $products = Product::query()
            ->whereIn('id', $sortedIds)
            ->lockForUpdate()
            ->orderBy('id')
            ->get()
            ->keyBy('id');

        foreach ($sortedIds as $productId) {
            if (! $products->has($productId)) {
                throw (new ModelNotFoundException)->setModel(Product::class, [$productId]);
            }
        }

        return $products;
    }

    public function decrementInventory(Product $product, int $quantity): Product
    {
        $available = $product->availableQuantity();

        if ($available < $quantity) {
            throw InsufficientInventoryException::forProduct($product->id, $quantity, $available);
        }

        $product->inventory_quantity -= $quantity;
        $product->save();

        return $product->fresh();
    }
}
