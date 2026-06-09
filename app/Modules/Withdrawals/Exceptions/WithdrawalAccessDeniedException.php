<?php

namespace App\Modules\Withdrawals\Exceptions;

use RuntimeException;

class WithdrawalAccessDeniedException extends RuntimeException
{
    public static function forUser(int $userId, int $withdrawalId): self
    {
        return new self("You do not have access to withdrawal {$withdrawalId}.");
    }
}
