<?php

namespace App\Modules\Admin\Services;

use App\Modules\Admin\Exceptions\AdminWithdrawalException;
use App\Modules\Ledger\DTOs\LedgerMovementDTO;
use App\Modules\Ledger\Enums\LedgerTransactionType;
use App\Modules\Ledger\Services\LedgerService;
use App\Modules\Withdrawals\Enums\WithdrawalStatus;
use App\Modules\Withdrawals\Models\Withdrawal;
use App\Modules\Withdrawals\Repositories\Contracts\WithdrawalRepositoryInterface;
use App\Modules\Withdrawals\Services\WithdrawalProcessorService;
use App\Shared\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminWithdrawalService
{
    public function __construct(
        private readonly WithdrawalRepositoryInterface $withdrawalRepository,
        private readonly LedgerService $ledgerService,
        private readonly WithdrawalProcessorService $withdrawalProcessor,
    ) {}

    public function listPending(int $perPage = 15): LengthAwarePaginator
    {
        return $this->withdrawalRepository->paginatePending($perPage);
    }

    public function approve(int $withdrawalId): Withdrawal
    {
        $withdrawal = $this->withdrawalRepository->findById($withdrawalId);

        if ($withdrawal === null) {
            throw AdminWithdrawalException::notFound($withdrawalId);
        }

        if ($this->isTerminal($withdrawal)) {
            return $withdrawal->load(['user:id,name,email', 'wallet:id,user_id,currency']);
        }

        if ($withdrawal->isProcessing() && ! $this->isStaleProcessing($withdrawal)) {
            throw AdminWithdrawalException::alreadyProcessing($withdrawalId);
        }

        // Admin approval must complete in-request; never rely on a background worker.
        $this->withdrawalProcessor->process($withdrawalId);

        return $this->withdrawalRepository->findById($withdrawalId)
            ->load(['user:id,name,email', 'wallet:id,user_id,currency']);
    }

    public function reject(int $withdrawalId, ?string $reason = null): Withdrawal
    {
        $withdrawal = DB::transaction(function () use ($withdrawalId, $reason): Withdrawal {
            $withdrawal = $this->withdrawalRepository->lockForUpdate($withdrawalId);

            if (! $withdrawal->isPending()) {
                throw AdminWithdrawalException::notPending($withdrawalId, $withdrawal->status->value);
            }

            $this->ledgerService->releaseWithdrawalLock(new LedgerMovementDTO(
                walletId: $withdrawal->wallet_id,
                amount: Money::format((string) $withdrawal->amount),
                transactionType: LedgerTransactionType::WithdrawalReversed,
                referenceType: 'withdrawal',
                referenceId: $withdrawal->id,
                metadata: array_filter(['admin_rejection_reason' => $reason]),
                transactionUuid: (string) Str::uuid(),
            ));

            return $this->withdrawalRepository->markCancelled($withdrawal, $reason);
        });

        return $withdrawal->load(['user:id,name,email', 'wallet:id,user_id,currency']);
    }

    private function isTerminal(Withdrawal $withdrawal): bool
    {
        return in_array($withdrawal->status, [
            WithdrawalStatus::Completed,
            WithdrawalStatus::Failed,
            WithdrawalStatus::Cancelled,
        ], true);
    }

    private function isStaleProcessing(Withdrawal $withdrawal): bool
    {
        if ($withdrawal->processing_started_at === null) {
            return true;
        }

        return $withdrawal->processing_started_at->lessThanOrEqualTo(
            now()->subMinutes((int) config('fintech.withdrawal.stuck_processing_minutes', 30)),
        );
    }
}
