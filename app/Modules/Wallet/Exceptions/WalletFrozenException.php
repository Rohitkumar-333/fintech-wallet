<?php

namespace App\Modules\Wallet\Exceptions;

use RuntimeException;

class WalletFrozenException extends RuntimeException
{
    public static function forWallet(int $walletId): self
    {
        return new self("Wallet {$walletId} is frozen and cannot accept transactions.");
    }
}
