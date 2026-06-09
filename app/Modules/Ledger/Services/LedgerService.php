<?php

namespace App\Modules\Ledger\Services;

use App\Modules\Ledger\DTOs\LedgerMovementDTO;
use App\Modules\Ledger\DTOs\LedgerResultDTO;
use App\Modules\Ledger\Enums\DebitCredit;
use App\Modules\Ledger\Enums\LedgerStatus;
use App\Modules\Ledger\Enums\LedgerTransactionType;
use App\Modules\Ledger\Exceptions\InsufficientFundsException;
use App\Modules\Ledger\Exceptions\InsufficientLockedFundsException;
use App\Modules\Ledger\Repositories\Contracts\WalletLedgerRepositoryInterface;
use App\Modules\Wallet\Exceptions\WalletFrozenException;
use App\Modules\Wallet\Repositories\Contracts\WalletRepositoryInterface;
use App\Shared\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;


class LedgerService
{
    public function __construct(
        private readonly WalletRepositoryInterface $walletRepository,
        private readonly WalletLedgerRepositoryInterface $ledgerRepository,
    ) {}

    public function credit(LedgerMovementDTO $dto): LedgerResultDTO
    {
        return $this->applyMovement($dto, DebitCredit::Credit);
    }

    public function debit(LedgerMovementDTO $dto): LedgerResultDTO
    {
        return $this->applyMovement($dto, DebitCredit::Debit);
    }

    public function lockForWithdrawal(LedgerMovementDTO $dto): LedgerResultDTO
    {
        if (! Money::isPositive($dto->formattedAmount())) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }

        $transactionUuid = $this->resolveTransactionUuid($dto->transactionUuid);

        return DB::transaction(function () use ($dto, $transactionUuid) {
            $wallet = $this->walletRepository->lockForUpdate($dto->walletId);

            if (! $wallet->isActive()) {
                throw WalletFrozenException::forWallet($wallet->id);
            }

            $opening = Money::format((string) $wallet->available_balance);
            $amount = $dto->formattedAmount();
            $closingAvailable = Money::subtract($opening, $amount);
            $lockedBefore = Money::format((string) $wallet->locked_balance);
            $lockedAfter = Money::add($lockedBefore, $amount);

            if (! Money::isGreaterThanOrEqual($opening, $amount)) {
                throw InsufficientFundsException::forWallet($wallet->id, $amount, $opening);
            }

            $ledgerEntry = $this->ledgerRepository->create([
                'transaction_uuid' => $transactionUuid,
                'wallet_id' => $wallet->id,
                'transaction_type' => LedgerTransactionType::WithdrawalRequest,
                'debit_credit' => DebitCredit::Debit,
                'amount' => $amount,
                'opening_balance' => $opening,
                'closing_balance' => $closingAvailable,
                'reference_type' => $dto->referenceType,
                'reference_id' => $dto->referenceId,
                'status' => LedgerStatus::Completed,
                'metadata' => array_merge($dto->metadata ?? [], [
                    'locked_before' => $lockedBefore,
                    'locked_after' => $lockedAfter,
                ]),
                'created_at' => now(),
            ]);

            $this->walletRepository->updateBalances($wallet, $closingAvailable, $lockedAfter);

            return new LedgerResultDTO($transactionUuid, $ledgerEntry, $closingAvailable);
        });
    }

    public function releaseWithdrawalLock(LedgerMovementDTO $dto): LedgerResultDTO
    {
        if (! Money::isPositive($dto->formattedAmount())) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }

        $transactionUuid = $this->resolveTransactionUuid($dto->transactionUuid);

        return DB::transaction(function () use ($dto, $transactionUuid) {
            $wallet = $this->walletRepository->lockForUpdate($dto->walletId);

            if (! $wallet->isActive()) {
                throw WalletFrozenException::forWallet($wallet->id);
            }

            $amount = $dto->formattedAmount();
            $opening = Money::format((string) $wallet->available_balance);
            $closing = Money::add($opening, $amount);
            $lockedBefore = Money::format((string) $wallet->locked_balance);
            $lockedAfter = Money::subtract($lockedBefore, $amount);

            if (! Money::isGreaterThanOrEqual($lockedBefore, $amount)) {
                throw InsufficientLockedFundsException::forWallet($wallet->id, $amount, $lockedBefore);
            }

            $ledgerEntry = $this->ledgerRepository->create([
                'transaction_uuid' => $transactionUuid,
                'wallet_id' => $wallet->id,
                'transaction_type' => LedgerTransactionType::WithdrawalReversed,
                'debit_credit' => DebitCredit::Credit,
                'amount' => $amount,
                'opening_balance' => $opening,
                'closing_balance' => $closing,
                'reference_type' => $dto->referenceType,
                'reference_id' => $dto->referenceId,
                'status' => LedgerStatus::Completed,
                'metadata' => array_merge($dto->metadata ?? [], [
                    'locked_before' => $lockedBefore,
                    'locked_after' => $lockedAfter,
                ]),
                'created_at' => now(),
            ]);

            $this->walletRepository->updateBalances($wallet, $closing, $lockedAfter);

            return new LedgerResultDTO($transactionUuid, $ledgerEntry, $closing);
        });
    }

    public function finalizeWithdrawal(LedgerMovementDTO $dto): LedgerResultDTO
    {
        if (! Money::isPositive($dto->formattedAmount())) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }

        $transactionUuid = $this->resolveTransactionUuid($dto->transactionUuid);

        return DB::transaction(function () use ($dto, $transactionUuid) {
            $wallet = $this->walletRepository->lockForUpdate($dto->walletId);

            if (! $wallet->isActive()) {
                throw WalletFrozenException::forWallet($wallet->id);
            }

            $amount = $dto->formattedAmount();
            $available = Money::format((string) $wallet->available_balance);
            $lockedBefore = Money::format((string) $wallet->locked_balance);
            $lockedAfter = Money::subtract($lockedBefore, $amount);

            if (! Money::isGreaterThanOrEqual($lockedBefore, $amount)) {
                throw InsufficientLockedFundsException::forWallet($wallet->id, $amount, $lockedBefore);
            }

            $ledgerEntry = $this->ledgerRepository->create([
                'transaction_uuid' => $transactionUuid,
                'wallet_id' => $wallet->id,
                'transaction_type' => LedgerTransactionType::WithdrawalProcessed,
                'debit_credit' => DebitCredit::Debit,
                'amount' => $amount,
                'opening_balance' => $available,
                'closing_balance' => $available,
                'reference_type' => $dto->referenceType,
                'reference_id' => $dto->referenceId,
                'status' => LedgerStatus::Completed,
                'metadata' => array_merge($dto->metadata ?? [], [
                    'locked_before' => $lockedBefore,
                    'locked_after' => $lockedAfter,
                ]),
                'created_at' => now(),
            ]);

            $this->walletRepository->updateBalances($wallet, $available, $lockedAfter);

            return new LedgerResultDTO($transactionUuid, $ledgerEntry, $available);
        });
    }

    private function applyMovement(LedgerMovementDTO $dto, DebitCredit $direction): LedgerResultDTO
    {
        if (! Money::isPositive($dto->formattedAmount())) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }

        $transactionUuid = $this->resolveTransactionUuid($dto->transactionUuid);

        return DB::transaction(function () use ($dto, $direction, $transactionUuid) {
            $wallet = $this->walletRepository->lockForUpdate($dto->walletId);

            if (! $wallet->isActive()) {
                throw WalletFrozenException::forWallet($wallet->id);
            }

            $opening = Money::format((string) $wallet->available_balance);
            $amount = $dto->formattedAmount();

            $closing = $direction === DebitCredit::Credit
                ? Money::add($opening, $amount)
                : Money::subtract($opening, $amount);

            if ($direction === DebitCredit::Debit && ! Money::isGreaterThanOrEqual($opening, $amount)) {
                throw InsufficientFundsException::forWallet($wallet->id, $amount, $opening);
            }

            $ledgerEntry = $this->ledgerRepository->create([
                'transaction_uuid' => $transactionUuid,
                'wallet_id' => $wallet->id,
                'transaction_type' => $dto->transactionType,
                'debit_credit' => $direction,
                'amount' => $amount,
                'opening_balance' => $opening,
                'closing_balance' => $closing,
                'reference_type' => $dto->referenceType,
                'reference_id' => $dto->referenceId,
                'status' => LedgerStatus::Completed,
                'metadata' => $dto->metadata,
                'created_at' => now(),
            ]);

            $this->walletRepository->updateAvailableBalance($wallet, $closing);

            return new LedgerResultDTO($transactionUuid, $ledgerEntry, $closing);
        });
    }

    private function resolveTransactionUuid(?string $transactionUuid): string
    {
        $uuid = $transactionUuid ?? (string) Str::uuid();

        if (! Str::isUuid($uuid)) {
            throw new InvalidArgumentException('Transaction UUID must be a valid UUID.');
        }

        return $uuid;
    }
}
