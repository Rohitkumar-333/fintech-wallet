<?php

namespace App\Modules\Ledger\DTOs;

use Illuminate\Support\Collection;

final readonly class LedgerTraceDTO
{
    public function __construct(
        public string $transactionUuid,
        public Collection $entries,
    ) {}
}
