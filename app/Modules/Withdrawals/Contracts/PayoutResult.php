<?php

namespace App\Modules\Withdrawals\Contracts;

final readonly class PayoutResult
{
    private function __construct(
        public bool $success,
        public ?string $failureReason = null,
    ) {}

    public static function success(): self
    {
        return new self(true);
    }

    public static function failed(string $reason): self
    {
        return new self(false, $reason);
    }
}
