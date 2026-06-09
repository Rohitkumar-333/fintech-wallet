<?php

namespace App\Modules\Products\Exceptions;

use RuntimeException;

class InsufficientInventoryException extends RuntimeException
{
    public static function forProduct(int $productId, int $requested, int $available): self
    {
        return new self(
            "Insufficient inventory for product {$productId}. Requested {$requested}, available {$available}.",
        );
    }
}
