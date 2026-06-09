<?php

namespace App\Modules\Withdrawals\Services;

use App\Models\User;
use App\Modules\Idempotency\Exceptions\IdempotencyConflictException;
use App\Modules\Ledger\DTOs\LedgerMovementDTO;
use App\Modules\Ledger\Enums\LedgerTransactionType;
use App\Modules\Ledger\Services\LedgerService;
use App\Modules\Wallet\Services\WalletService;
use App\Modules\Withdrawals\Enums\WithdrawalStatus;
use App\Modules\Withdrawals\Exceptions\WithdrawalAccessDeniedException;
use App\Modules\Withdrawals\Exceptions\WithdrawalLimitExceededException;
use App\Modules\Withdrawals\Jobs\ProcessWithdrawalJob;
use App\Modules\Withdrawals\Models\Withdrawal;
use App\Modules\Withdrawals\Repositories\Contracts\WithdrawalRepositoryInterface;
use App\Shared\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WithdrawalService
{
    public function __construct(
        private readonly WithdrawalRepositoryInterface $withdrawalRepository,
        private readonly WalletService $walletService,
        private readonly LedgerService $ledgerService,
        private readonly WithdrawalProcessorService $withdrawalProcessor,
    ) {}

    public function requestWithdrawal(
        User $user,
        string $amount,
        array $payoutDetails,
        string $idempotencyKey,
    ): Withdrawal {
        $existing = $this->withdrawalRepository->findByIdempotencyKey($idempotencyKey);

        if ($existing !== null) {
            return $this->resumeExistingWithdrawal($user, $existing);
        }

        $formattedAmount = Money::format($amount);

        $withdrawal = DB::transaction(function () use ($user, $formattedAmount, $payoutDetails, $idempotencyKey) {
            $this->validateLimits($user, $formattedAmount);

            $wallet = $this->walletService->getOrCreateWallet($user);
            $transactionUuid = (string) Str::uuid();

            $withdrawal = $this->withdrawalRepository->create([
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'amount' => $formattedAmount,
                'status' => WithdrawalStatus::Pending,
                'idempotency_key' => $idempotencyKey,
                'transaction_uuid' => $transactionUuid,
                'payout_details' => $payoutDetails,
            ]);

            $this->ledgerService->lockForWithdrawal(new LedgerMovementDTO(
                walletId: $wallet->id,
                amount: $formattedAmount,
                transactionType: LedgerTransactionType::WithdrawalRequest,
                referenceType: 'withdrawal',
                referenceId: $withdrawal->id,
                metadata: ['idempotency_key' => $idempotencyKey],
                transactionUuid: $transactionUuid,
            ));

            return $withdrawal;
        });

        $this->dispatchProcessing($withdrawal->id);

        return $withdrawal->fresh();
    }

    public function processWithdrawal(int $withdrawalId): void
    {
        $this->withdrawalProcessor->process($withdrawalId);
    }

    public function getWithdrawal(User $user, int $withdrawalId): Withdrawal
    {
        $withdrawal = $this->withdrawalRepository->findByIdForUser($withdrawalId, $user);

        if ($withdrawal === null) {
            throw WithdrawalAccessDeniedException::forUser($user->id, $withdrawalId);
        }

        return $withdrawal;
    }

    public function listWithdrawals(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return $this->withdrawalRepository->paginateByUser($user, $perPage);
    }

    private function validateLimits(User $user, string $amount): void
    {
        $minimum = Money::format((string) config('fintech.limits.withdrawal_min_amount', '10.0000'));

        if (! Money::isGreaterThanOrEqual($amount, $minimum)) {
            throw WithdrawalLimitExceededException::belowMinimum($minimum, $amount);
        }

        $dailyLimit = Money::format((string) config('fintech.limits.withdrawal_daily_limit', '50000.0000'));
        $dailyTotal = $this->withdrawalRepository->sumDailyAmountForUser($user);
        $projected = Money::add($dailyTotal, $amount);

        if (! Money::isGreaterThanOrEqual($dailyLimit, $projected)) {
            throw WithdrawalLimitExceededException::dailyLimitExceeded($dailyLimit, $amount);
        }
    }

    private function resumeExistingWithdrawal(User $user, Withdrawal $withdrawal): Withdrawal
    {
        if ($withdrawal->user_id !== $user->id) {
            throw IdempotencyConflictException::duplicateKeyDifferentPayload();
        }

        if ($withdrawal->isPending()) {
            $this->dispatchProcessing($withdrawal->id);
        }

        return $withdrawal->fresh();
    }

    private function dispatchProcessing(int $withdrawalId): void
    {
        if (config('queue.default') === 'sync') {
            $this->withdrawalProcessor->process($withdrawalId);
        } else {
            ProcessWithdrawalJob::dispatch($withdrawalId);
        }
    }
}
