<?php

namespace App\Modules\Ledger\Services;

use App\Models\User;
use App\Modules\Ledger\DTOs\LedgerAuditFilterDTO;
use App\Modules\Ledger\DTOs\LedgerAuditSummaryDTO;
use App\Modules\Ledger\DTOs\LedgerTraceDTO;
use App\Modules\Ledger\Enums\DebitCredit;
use App\Modules\Ledger\Exceptions\LedgerAccessDeniedException;
use App\Modules\Ledger\Exceptions\LedgerNotFoundException;
use App\Modules\Ledger\Repositories\Contracts\WalletLedgerRepositoryInterface;
use App\Modules\Wallet\Exceptions\WalletAccessDeniedException;
use App\Modules\Wallet\Repositories\Contracts\WalletRepositoryInterface;
use App\Shared\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class LedgerAuditService
{
    public function __construct(
        private readonly WalletLedgerRepositoryInterface $ledgerRepository,
        private readonly WalletRepositoryInterface $walletRepository,
    ) {}

    public function traceTransaction(User $user, string $transactionUuid): LedgerTraceDTO
    {
        $entries = $this->ledgerRepository->findByTransactionUuid($transactionUuid);

        if ($entries->isEmpty()) {
            throw LedgerNotFoundException::forTransaction($transactionUuid);
        }

        $this->assertUserOwnsEntries($user, $entries);

        return new LedgerTraceDTO($transactionUuid, $entries);
    }

    public function traceReference(User $user, string $referenceType, int $referenceId): LedgerTraceDTO
    {
        $entries = $this->ledgerRepository->findByReference($referenceType, $referenceId);

        if ($entries->isEmpty()) {
            throw LedgerNotFoundException::forReference($referenceType, $referenceId);
        }

        $this->assertUserOwnsEntries($user, $entries);

        $transactionUuid = (string) $entries->first()->transaction_uuid;

        return new LedgerTraceDTO($transactionUuid, $entries);
    }

    public function traceTransactionForAdmin(string $transactionUuid): LedgerTraceDTO
    {
        $entries = $this->ledgerRepository->findByTransactionUuid($transactionUuid);

        if ($entries->isEmpty()) {
            throw LedgerNotFoundException::forTransaction($transactionUuid);
        }

        return new LedgerTraceDTO($transactionUuid, $entries);
    }

    public function traceReferenceForAdmin(string $referenceType, int $referenceId): LedgerTraceDTO
    {
        $entries = $this->ledgerRepository->findByReference($referenceType, $referenceId);

        if ($entries->isEmpty()) {
            throw LedgerNotFoundException::forReference($referenceType, $referenceId);
        }

        $transactionUuid = (string) $entries->first()->transaction_uuid;

        return new LedgerTraceDTO($transactionUuid, $entries);
    }

    public function audit(LedgerAuditFilterDTO $filters): LengthAwarePaginator
    {
        return $this->ledgerRepository->paginateAudit($filters);
    }

    public function summarizeWallet(User $user, int $walletId): LedgerAuditSummaryDTO
    {
        $wallet = $this->walletRepository->findById($walletId);

        if ($wallet === null || $wallet->user_id !== $user->id) {
            throw WalletAccessDeniedException::forUser($user->id, $walletId);
        }

        return $this->buildSummary($walletId);
    }

    public function summarizeWalletForAdmin(int $walletId): LedgerAuditSummaryDTO
    {
        $wallet = $this->walletRepository->findById($walletId);

        if ($wallet === null) {
            throw WalletAccessDeniedException::forUser(0, $walletId);
        }

        return $this->buildSummary($walletId);
    }

    private function buildSummary(int $walletId): LedgerAuditSummaryDTO
    {
        $rows = $this->ledgerRepository->summarizeByWallet($walletId);

        $totalCredits = '0.0000';
        $totalDebits = '0.0000';
        $entryCount = 0;
        $totalsByType = [];

        foreach ($rows as $row) {
            $entryCount += $row['count'];
            $type = $row['transaction_type'];

            if (! isset($totalsByType[$type])) {
                $totalsByType[$type] = ['count' => 0, 'total_amount' => '0.0000'];
            }

            $totalsByType[$type]['count'] += $row['count'];
            $totalsByType[$type]['total_amount'] = Money::add(
                $totalsByType[$type]['total_amount'],
                $row['total_amount'],
            );

            if ($row['debit_credit'] === DebitCredit::Credit->value) {
                $totalCredits = Money::add($totalCredits, $row['total_amount']);
            } else {
                $totalDebits = Money::add($totalDebits, $row['total_amount']);
            }
        }

        return new LedgerAuditSummaryDTO(
            walletId: $walletId,
            entryCount: $entryCount,
            totalCredits: $totalCredits,
            totalDebits: $totalDebits,
            totalsByType: $totalsByType,
        );
    }

    private function assertUserOwnsEntries(User $user, Collection $entries): void
    {
        $walletIds = $entries->pluck('wallet_id')->unique();

        foreach ($walletIds as $walletId) {
            $wallet = $this->walletRepository->findById((int) $walletId);

            if ($wallet === null || $wallet->user_id !== $user->id) {
                throw LedgerAccessDeniedException::forUser(
                    $user->id,
                    (string) $entries->first()->transaction_uuid,
                );
            }
        }
    }
}
