<?php

namespace App\Modules\Orders\DTOs;

final readonly class OrderLineDTO
{
    public function __construct(
        public int $productId,
        public int $quantity,
        public string $unitPrice,
        public string $lineTotal,
    ) {}
}
