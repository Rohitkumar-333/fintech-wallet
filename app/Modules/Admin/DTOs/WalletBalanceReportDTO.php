<?php

namespace App\Modules\Admin\DTOs;

final readonly class WalletBalanceReportDTO
{
    public function __construct(
        public string $totalAvailable,
        public string $totalLocked,
        public string $totalBalance,
        public int $walletCount,
    ) {}
}
