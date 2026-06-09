<?php

namespace App\Modules\Wallet\Exceptions;

use RuntimeException;

class WalletAccessDeniedException extends RuntimeException
{
    public static function forUser(int $userId, int $walletId): self
    {
        return new self("User {$userId} cannot access wallet {$walletId}.");
    }
}
