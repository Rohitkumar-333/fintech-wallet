<?php

namespace App\Modules\Auth\Exceptions;

use RuntimeException;

class AccountSuspendedException extends RuntimeException
{
    public static function forUser(int $userId): self
    {
        return new self("User account {$userId} is suspended.");
    }
}
