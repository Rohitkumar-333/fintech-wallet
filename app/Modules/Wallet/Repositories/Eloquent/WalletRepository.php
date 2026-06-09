<?php

namespace App\Modules\Wallet\Repositories\Eloquent;

use App\Models\User;
use App\Modules\Wallet\Models\Wallet;
use App\Modules\Wallet\Repositories\Contracts\WalletRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class WalletRepository implements WalletRepositoryInterface
{
    public function findById(int $id): ?Wallet
    {
        return Wallet::query()->find($id);
    }

    public function findByUser(User $user): ?Wallet
    {
        return Wallet::query()->where('user_id', $user->id)->first();
    }

    public function lockForUpdate(int $walletId): Wallet
    {
        $wallet = Wallet::query()->lockForUpdate()->find($walletId);

        if ($wallet === null) {
            throw (new ModelNotFoundException)->setModel(Wallet::class, [$walletId]);
        }

        return $wallet;
    }

    public function create(array $attributes): Wallet
    {
        return Wallet::query()->create($attributes);
    }

    public function updateAvailableBalance(Wallet $wallet, string $newAvailableBalance): Wallet
    {
        $wallet->available_balance = $newAvailableBalance;
        $wallet->version = $wallet->version + 1;
        $wallet->save();

        return $wallet->fresh();
    }

    public function updateBalances(Wallet $wallet, string $availableBalance, string $lockedBalance): Wallet
    {
        $wallet->available_balance = $availableBalance;
        $wallet->locked_balance = $lockedBalance;
        $wallet->version = $wallet->version + 1;
        $wallet->save();

        return $wallet->fresh();
    }
}
