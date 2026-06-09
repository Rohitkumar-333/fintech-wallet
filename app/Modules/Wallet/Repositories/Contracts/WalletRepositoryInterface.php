<?php

namespace App\Modules\Wallet\Repositories\Contracts;

use App\Models\User;
use App\Modules\Wallet\Models\Wallet;

interface WalletRepositoryInterface
{
    public function findById(int $id): ?Wallet;

    public function findByUser(User $user): ?Wallet;

    public function lockForUpdate(int $walletId): Wallet;

    public function create(array $attributes): Wallet;

    public function updateAvailableBalance(Wallet $wallet, string $newAvailableBalance): Wallet;

    public function updateBalances(Wallet $wallet, string $availableBalance, string $lockedBalance): Wallet;
}
