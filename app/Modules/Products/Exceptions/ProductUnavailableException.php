<?php

namespace App\Modules\Products\Exceptions;

use RuntimeException;

class ProductUnavailableException extends RuntimeException
{
    public static function forProduct(int $productId): self
    {
        return new self("Product {$productId} is not available for purchase.");
    }
}
