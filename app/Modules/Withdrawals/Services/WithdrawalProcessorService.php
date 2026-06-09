<?php

namespace App\Modules\Withdrawals\Services;

use App\Modules\Ledger\DTOs\LedgerMovementDTO;
use App\Modules\Ledger\Enums\LedgerTransactionType;
use App\Modules\Ledger\Services\LedgerService;
use App\Modules\Withdrawals\Contracts\PayoutProcessorInterface;
use App\Modules\Withdrawals\Enums\WithdrawalStatus;
use App\Modules\Withdrawals\Exceptions\WithdrawalProcessingException;
use App\Modules\Withdrawals\Jobs\ProcessWithdrawalJob;
use App\Modules\Withdrawals\Models\Withdrawal;
use App\Modules\Withdrawals\Repositories\Contracts\WithdrawalRepositoryInterface;
use App\Shared\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class WithdrawalProcessorService
{
    public function __construct(
        private readonly WithdrawalRepositoryInterface $withdrawalRepository,
        private readonly LedgerService $ledgerService,
        private readonly PayoutProcessorInterface $payoutProcessor,
        private readonly WithdrawalJobLockService $jobLockService,
    ) {}

    public function process(int $withdrawalId, int $attempt = 1): void
    {
        $this->jobLockService->execute($withdrawalId, function () use ($withdrawalId, $attempt): void {
            $this->processWithinLock($withdrawalId, $attempt);
        });
    }

    public function handleExhaustedRetries(int $withdrawalId, Throwable $exception): void
    {
        DB::transaction(function () use ($withdrawalId, $exception): void {
            $withdrawal = $this->withdrawalRepository->lockForUpdate($withdrawalId);

            if ($this->isTerminal($withdrawal)) {
                return;
            }

            $this->reverseAndFail(
                $withdrawal,
                'Job exhausted after '.config('fintech.job.max_tries', 3).' attempts: '.$exception->getMessage(),
            );
        });

        Log::channel('daily')->error('Withdrawal job moved to dead-letter state.', [
            'withdrawal_id' => $withdrawalId,
            'exception' => $exception->getMessage(),
        ]);
    }

    public function recoverStuck(int $staleMinutes): int
    {
        $stuck = $this->withdrawalRepository->findStuckProcessing($staleMinutes);
        $recovered = 0;

        foreach ($stuck as $withdrawal) {
            DB::transaction(function () use ($withdrawal, &$recovered): void {
                $locked = $this->withdrawalRepository->lockForUpdate($withdrawal->id);

                if ($locked->status !== WithdrawalStatus::Processing) {
                    return;
                }

                if ($locked->processing_started_at !== null
                    && $locked->processing_started_at->greaterThan(now()->subMinutes((int) config('fintech.withdrawal.stuck_processing_minutes', 30)))) {
                    return;
                }

                $this->withdrawalRepository->resetToPending($locked);
                ProcessWithdrawalJob::dispatch($locked->id);
                $recovered++;
            });
        }

        if ($recovered > 0) {
            Log::channel('daily')->info('Recovered stuck withdrawal jobs.', [
                'count' => $recovered,
                'stale_minutes' => $staleMinutes,
            ]);
        }

        return $recovered;
    }

    private function processWithinLock(int $withdrawalId, int $attempt): void
    {
        DB::transaction(function () use ($withdrawalId, $attempt): void {
            $withdrawal = $this->withdrawalRepository->lockForUpdate($withdrawalId);

            if ($this->isTerminal($withdrawal)) {
                return;
            }

            if ($withdrawal->status === WithdrawalStatus::Processing && ! $this->isStale($withdrawal)) {
                return;
            }

            if ($withdrawal->isPending() || ($withdrawal->status === WithdrawalStatus::Processing && $this->isStale($withdrawal))) {
                $withdrawal = $this->withdrawalRepository->markProcessing($withdrawal);
            }

            try {
                $payoutResult = $this->payoutProcessor->process($withdrawal);
            } catch (Throwable $exception) {
                throw WithdrawalProcessingException::transient(
                    "Payout processor error on attempt {$attempt}: ".$exception->getMessage(),
                );
            }

            $amount = Money::format((string) $withdrawal->amount);
            $processUuid = (string) Str::uuid();

            if ($payoutResult->success) {
                $this->ledgerService->finalizeWithdrawal(new LedgerMovementDTO(
                    walletId: $withdrawal->wallet_id,
                    amount: $amount,
                    transactionType: LedgerTransactionType::WithdrawalProcessed,
                    referenceType: 'withdrawal',
                    referenceId: $withdrawal->id,
                    metadata: ['attempt' => $attempt, 'payout' => 'completed'],
                    transactionUuid: $processUuid,
                ));

                $this->withdrawalRepository->markCompleted($withdrawal);

                return;
            }

            $this->reverseAndFail(
                $withdrawal,
                $payoutResult->failureReason ?? 'Payout processor returned failure.',
                $processUuid,
            );
        });
    }

    private function reverseAndFail(Withdrawal $withdrawal, string $reason, ?string $transactionUuid = null): void
    {
        $amount = Money::format((string) $withdrawal->amount);

        $this->ledgerService->releaseWithdrawalLock(new LedgerMovementDTO(
            walletId: $withdrawal->wallet_id,
            amount: $amount,
            transactionType: LedgerTransactionType::WithdrawalReversed,
            referenceType: 'withdrawal',
            referenceId: $withdrawal->id,
            metadata: ['failure_reason' => $reason],
            transactionUuid: $transactionUuid ?? (string) Str::uuid(),
        ));

        $this->withdrawalRepository->markFailedFromJob($withdrawal, $reason);
    }

    private function isTerminal(Withdrawal $withdrawal): bool
    {
        return in_array($withdrawal->status, [
            WithdrawalStatus::Completed,
            WithdrawalStatus::Failed,
            WithdrawalStatus::Cancelled,
        ], true);
    }

    private function isStale(Withdrawal $withdrawal): bool
    {
        if ($withdrawal->processing_started_at === null) {
            return true;
        }

        return $withdrawal->processing_started_at->lessThanOrEqualTo(
            now()->subMinutes((int) config('fintech.withdrawal.stuck_processing_minutes', 30)),
        );
    }
}
