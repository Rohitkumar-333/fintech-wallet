<?php

namespace App\Modules\Wallet\DTOs;

final readonly class WalletBalanceDTO
{
    public function __construct(
        public int $walletId,
        public string $currency,
        public string $availableBalance,
        public string $lockedBalance,
        public string $totalBalance,
        public int $version,
    ) {}
}
