<?php

namespace App\Modules\Wallet\Services;

use App\Models\User;
use App\Modules\Ledger\DTOs\LedgerMovementDTO;
use App\Modules\Ledger\Enums\LedgerTransactionType;
use App\Modules\Ledger\Services\LedgerService;
use App\Modules\Wallet\DTOs\WalletBalanceDTO;
use App\Modules\Wallet\Enums\WalletStatus;
use App\Modules\Wallet\Exceptions\WalletAccessDeniedException;
use App\Modules\Wallet\Models\Wallet;
use App\Modules\Wallet\Repositories\Contracts\WalletRepositoryInterface;
use App\Modules\Ledger\Repositories\Contracts\WalletLedgerRepositoryInterface;
use App\Modules\Ledger\DTOs\LedgerResultDTO;
use App\Shared\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function __construct(
        private readonly WalletRepositoryInterface $walletRepository,
        private readonly WalletLedgerRepositoryInterface $ledgerRepository,
        private readonly LedgerService $ledgerService,
    ) {}

    public function getOrCreateWallet(User $user): Wallet
    {
        $wallet = $this->walletRepository->findByUser($user);

        if ($wallet !== null) {
            return $wallet;
        }

        return $this->walletRepository->create([
            'user_id' => $user->id,
            'available_balance' => '0.0000',
            'locked_balance' => '0.0000',
            'version' => 0,
            'status' => WalletStatus::Active,
            'currency' => config('fintech.default_currency', 'USD'),
        ]);
    }

    public function getBalance(User $user, ?int $walletId = null): WalletBalanceDTO
    {
        $wallet = $this->resolveWallet($user, $walletId);

        $available = Money::format((string) $wallet->available_balance);
        $locked = Money::format((string) $wallet->locked_balance);

        return new WalletBalanceDTO(
            walletId: $wallet->id,
            currency: $wallet->currency,
            availableBalance: $available,
            lockedBalance: $locked,
            totalBalance: Money::add($available, $locked),
            version: $wallet->version,
        );
    }

    public function getHistory(User $user, ?int $walletId = null, int $perPage = 15): LengthAwarePaginator
    {
        $wallet = $this->resolveWallet($user, $walletId);

        return $this->ledgerRepository->paginateByWallet($wallet->id, $perPage);
    }

    public function topup(User $user, string $amount, ?array $metadata = null): LedgerResultDTO
    {
        return DB::transaction(function () use ($user, $amount, $metadata) {
            $wallet = $this->getOrCreateWallet($user);

            return $this->ledgerService->credit(new LedgerMovementDTO(
                walletId: $wallet->id,
                amount: $amount,
                transactionType: LedgerTransactionType::WalletTopup,
                referenceType: 'wallet_topup',
                referenceId: $wallet->id,
                metadata: $metadata,
            ));
        });
    }

    private function resolveWallet(User $user, ?int $walletId): Wallet
    {
        if ($walletId === null) {
            return $this->getOrCreateWallet($user);
        }

        $wallet = $this->walletRepository->findById($walletId);

        if ($wallet === null || $wallet->user_id !== $user->id) {
            throw WalletAccessDeniedException::forUser($user->id, $walletId);
        }

        return $wallet;
    }
}
