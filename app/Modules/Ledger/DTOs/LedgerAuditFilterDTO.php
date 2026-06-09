<?php

namespace App\Modules\Ledger\DTOs;

use App\Modules\Ledger\Enums\LedgerStatus;
use App\Modules\Ledger\Enums\LedgerTransactionType;

final readonly class LedgerAuditFilterDTO
{
    public function __construct(
        public ?int $walletId = null,
        public ?string $transactionUuid = null,
        public ?LedgerTransactionType $transactionType = null,
        public ?LedgerStatus $status = null,
        public ?string $referenceType = null,
        public ?int $referenceId = null,
        public ?string $fromDate = null,
        public ?string $toDate = null,
        public int $perPage = 15,
    ) {}
}
