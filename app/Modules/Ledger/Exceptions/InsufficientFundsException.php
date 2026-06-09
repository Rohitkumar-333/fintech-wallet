<?php

namespace App\Modules\Ledger\Exceptions;

use RuntimeException;

class InsufficientFundsException extends RuntimeException
{
    public static function forWallet(int $walletId, string $requested, string $available): self
    {
        return new self(
            "Insufficient funds on wallet {$walletId}. Requested: {$requested}, available: {$available}."
        );
    }
}
