<?php

namespace App\Modules\Ledger\DTOs;

final readonly class LedgerAuditSummaryDTO
{
    public function __construct(
        public int $walletId,
        public int $entryCount,
        public string $totalCredits,
        public string $totalDebits,
        public array $totalsByType,
    ) {}
}
