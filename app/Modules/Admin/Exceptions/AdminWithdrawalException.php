<?php

namespace App\Modules\Admin\Exceptions;

use RuntimeException;

class AdminWithdrawalException extends RuntimeException
{
    public static function notPending(int $withdrawalId, string $status): self
    {
        return new self("Withdrawal {$withdrawalId} is not pending (current status: {$status}).");
    }

    public static function notFound(int $withdrawalId): self
    {
        return new self("Withdrawal {$withdrawalId} not found.");
    }

    public static function alreadyProcessing(int $withdrawalId): self
    {
        return new self("Withdrawal {$withdrawalId} is already being processed.");
    }
}
