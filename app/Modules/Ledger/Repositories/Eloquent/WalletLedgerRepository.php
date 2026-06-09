<?php

namespace App\Modules\Ledger\Repositories\Eloquent;

use App\Modules\Ledger\DTOs\LedgerAuditFilterDTO;
use App\Modules\Ledger\Models\WalletLedger;
use App\Modules\Ledger\Repositories\Contracts\WalletLedgerRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WalletLedgerRepository implements WalletLedgerRepositoryInterface
{
    public function create(array $attributes): WalletLedger
    {
        return WalletLedger::query()->create($attributes);
    }

    public function paginateByWallet(int $walletId, int $perPage = 15): LengthAwarePaginator
    {
        return WalletLedger::query()
            ->where('wallet_id', $walletId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function findByTransactionUuid(string $transactionUuid): Collection
    {
        return WalletLedger::query()
            ->where('transaction_uuid', $transactionUuid)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    public function findByReference(string $referenceType, int $referenceId): Collection
    {
        return WalletLedger::query()
            ->where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    public function paginateAudit(LedgerAuditFilterDTO $filters): LengthAwarePaginator
    {
        $query = WalletLedger::query()->orderByDesc('created_at')->orderByDesc('id');

        if ($filters->walletId !== null) {
            $query->where('wallet_id', $filters->walletId);
        }

        if ($filters->transactionUuid !== null) {
            $query->where('transaction_uuid', $filters->transactionUuid);
        }

        if ($filters->transactionType !== null) {
            $query->where('transaction_type', $filters->transactionType);
        }

        if ($filters->status !== null) {
            $query->where('status', $filters->status);
        }

        if ($filters->referenceType !== null) {
            $query->where('reference_type', $filters->referenceType);
        }

        if ($filters->referenceId !== null) {
            $query->where('reference_id', $filters->referenceId);
        }

        if ($filters->fromDate !== null) {
            $query->where('created_at', '>=', $filters->fromDate);
        }

        if ($filters->toDate !== null) {
            $query->where('created_at', '<=', $filters->toDate.' 23:59:59');
        }

        return $query->paginate($filters->perPage);
    }

    public function summarizeByWallet(int $walletId): array
    {
        return DB::table('wallet_ledgers')
            ->select([
                'transaction_type',
                'debit_credit',
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(amount) as total_amount'),
            ])
            ->where('wallet_id', $walletId)
            ->groupBy('transaction_type', 'debit_credit')
            ->orderBy('transaction_type')
            ->get()
            ->map(fn ($row) => [
                'transaction_type' => (string) $row->transaction_type,
                'debit_credit' => (string) $row->debit_credit,
                'count' => (int) $row->count,
                'total_amount' => number_format((float) $row->total_amount, 4, '.', ''),
            ])
            ->all();
    }
}
