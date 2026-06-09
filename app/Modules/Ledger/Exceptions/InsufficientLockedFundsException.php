<?php

namespace App\Modules\Ledger\Exceptions;

use RuntimeException;

class InsufficientLockedFundsException extends RuntimeException
{
    public static function forWallet(int $walletId, string $requested, string $locked): self
    {
        return new self(
            "Insufficient locked balance on wallet {$walletId}. Requested {$requested}, locked {$locked}.",
        );
    }
}
