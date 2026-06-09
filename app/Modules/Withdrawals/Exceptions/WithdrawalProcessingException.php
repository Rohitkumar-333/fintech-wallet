<?php

namespace App\Modules\Withdrawals\Exceptions;

use RuntimeException;

class WithdrawalProcessingException extends RuntimeException
{
    public static function transient(string $message): self
    {
        return new self($message);
    }
}
