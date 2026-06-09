<?php

namespace App\Modules\Ledger\Repositories\Contracts;

use App\Modules\Ledger\DTOs\LedgerAuditFilterDTO;
use App\Modules\Ledger\Models\WalletLedger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface WalletLedgerRepositoryInterface
{
    public function create(array $attributes): WalletLedger;

    public function paginateByWallet(int $walletId, int $perPage = 15): LengthAwarePaginator;

    public function findByTransactionUuid(string $transactionUuid): Collection;

    public function findByReference(string $referenceType, int $referenceId): Collection;

    public function paginateAudit(LedgerAuditFilterDTO $filters): LengthAwarePaginator;

    public function summarizeByWallet(int $walletId): array;
}
