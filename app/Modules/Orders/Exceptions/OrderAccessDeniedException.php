<?php

namespace App\Modules\Orders\Exceptions;

use RuntimeException;

class OrderAccessDeniedException extends RuntimeException
{
    public static function forUser(int $userId, int $orderId): self
    {
        return new self("You do not have access to order {$orderId}.");
    }
}
