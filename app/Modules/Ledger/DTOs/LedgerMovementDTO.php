<?php

namespace App\Modules\Ledger\DTOs;

use App\Modules\Ledger\Enums\LedgerTransactionType;

final readonly class LedgerMovementDTO
{
    public function __construct(
        public int $walletId,
        public string $amount,
        public LedgerTransactionType $transactionType,
        public ?string $referenceType = null,
        public ?int $referenceId = null,
        public ?array $metadata = null,
        public ?string $transactionUuid = null,
    ) {}

    public function formattedAmount(): string
    {
        return number_format((float) $this->amount, 4, '.', '');
    }
}
