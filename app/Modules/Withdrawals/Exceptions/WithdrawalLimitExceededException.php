<?php

namespace App\Modules\Withdrawals\Exceptions;

use RuntimeException;

class WithdrawalLimitExceededException extends RuntimeException
{
    public static function dailyLimitExceeded(string $limit, string $requested): self
    {
        return new self("Daily withdrawal limit of {$limit} would be exceeded. Requested {$requested}.");
    }

    public static function belowMinimum(string $minimum, string $amount): self
    {
        return new self("Withdrawal amount {$amount} is below the minimum of {$minimum}.");
    }
}
