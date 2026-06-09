<?php

namespace App\Modules\Ledger\Exceptions;

use RuntimeException;

class LedgerImmutableException extends RuntimeException
{
    public static function cannotModify(): self
    {
        return new self('Ledger entries are immutable and cannot be updated.');
    }

    public static function cannotDelete(): self
    {
        return new self('Ledger entries are immutable and cannot be deleted.');
    }
}
