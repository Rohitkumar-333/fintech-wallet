<?php

namespace App\Modules\Ledger\Exceptions;

use RuntimeException;

class LedgerAccessDeniedException extends RuntimeException
{
    public static function forUser(int $userId, string $transactionUuid): self
    {
        return new self("You do not have access to ledger transaction {$transactionUuid}.");
    }
}
