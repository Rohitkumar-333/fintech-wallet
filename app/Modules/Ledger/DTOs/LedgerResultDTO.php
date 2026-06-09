<?php

namespace App\Modules\Ledger\DTOs;

use App\Modules\Ledger\Models\WalletLedger;

final readonly class LedgerResultDTO
{
    public function __construct(
        public string $transactionUuid,
        public WalletLedger $ledgerEntry,
        public string $availableBalanceAfter,
    ) {}
}
