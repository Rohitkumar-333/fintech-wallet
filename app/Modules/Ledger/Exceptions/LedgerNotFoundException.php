<?php

namespace App\Modules\Ledger\Exceptions;

use RuntimeException;

class LedgerNotFoundException extends RuntimeException
{
    public static function forTransaction(string $transactionUuid): self
    {
        return new self("No ledger entries found for transaction UUID: {$transactionUuid}.");
    }

    public static function forReference(string $referenceType, int $referenceId): self
    {
        return new self("No ledger entries found for reference {$referenceType}:{$referenceId}.");
    }
}
