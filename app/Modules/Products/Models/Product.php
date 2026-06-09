<?php

namespace App\Modules\Products\Models;

use App\Modules\Products\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'name',
        'price',
        'inventory_quantity',
        'reserved_quantity',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:4',
            'inventory_quantity' => 'integer',
            'reserved_quantity' => 'integer',
            'status' => ProductStatus::class,
        ];
    }

    public function isActive(): bool
    {
        return $this->status === ProductStatus::Active;
    }

    public function availableQuantity(): int
    {
        return $this->inventory_quantity - $this->reserved_quantity;
    }
}
