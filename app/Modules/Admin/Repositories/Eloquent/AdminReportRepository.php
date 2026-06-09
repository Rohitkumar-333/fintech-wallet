<?php

namespace App\Modules\Admin\Repositories\Eloquent;

use App\Modules\Admin\DTOs\WalletBalanceReportDTO;
use App\Modules\Admin\Repositories\Contracts\AdminReportRepositoryInterface;
use App\Modules\Ledger\Enums\LedgerStatus;
use App\Modules\Wallet\Models\Wallet;
use App\Modules\Withdrawals\Enums\WithdrawalStatus;
use App\Modules\Withdrawals\Models\Withdrawal;
use App\Shared\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class AdminReportRepository implements AdminReportRepositoryInterface
{
    public function aggregateWalletBalances(): WalletBalanceReportDTO
    {
        $row = Wallet::query()
            ->selectRaw('COALESCE(SUM(available_balance), 0) as total_available')
            ->selectRaw('COALESCE(SUM(locked_balance), 0) as total_locked')
            ->selectRaw('COUNT(*) as wallet_count')
            ->first();

        $available = Money::format((string) ($row->total_available ?? '0'));
        $locked = Money::format((string) ($row->total_locked ?? '0'));

        return new WalletBalanceReportDTO(
            totalAvailable: $available,
            totalLocked: $locked,
            totalBalance: Money::add($available, $locked),
            walletCount: (int) ($row->wallet_count ?? 0),
        );
    }

    public function paginateFailedTransactions(int $perPage = 15): LengthAwarePaginator
    {
        $ledgerQuery = DB::table('wallet_ledgers')
            ->select([
                DB::raw("'ledger' as source_type"),
                'id',
                'wallet_id',
                'transaction_uuid',
                'transaction_type',
                'amount',
                'status',
                'reference_type',
                'reference_id',
                'metadata',
                'created_at',
            ])
            ->where('status', LedgerStatus::Failed->value);

        $withdrawalQuery = DB::table('withdrawals')
            ->select([
                DB::raw("'withdrawal' as source_type"),
                'id',
                'wallet_id',
                'transaction_uuid',
                DB::raw("'' as transaction_type"),
                'amount',
                'status',
                DB::raw("'withdrawal' as reference_type"),
                'id as reference_id',
                'payout_details as metadata',
                'updated_at as created_at',
            ])
            ->where('status', WithdrawalStatus::Failed->value);

        $union = $ledgerQuery->unionAll($withdrawalQuery);

        return DB::query()
            ->fromSub($union, 'failed_transactions')
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function paginateProcessedWithdrawals(int $perPage = 15): LengthAwarePaginator
    {
        return Withdrawal::query()
            ->with([
                'user:id,name,email',
                'wallet:id,user_id,currency',
            ])
            ->where('status', WithdrawalStatus::Completed)
            ->orderByDesc('updated_at')
            ->paginate($perPage);
    }

    public function paginateTopUsersByVolume(int $perPage = 15): LengthAwarePaginator
    {
        return DB::table('wallet_ledgers')
            ->join('wallets', 'wallets.id', '=', 'wallet_ledgers.wallet_id')
            ->join('users', 'users.id', '=', 'wallets.user_id')
            ->select([
                'users.id as user_id',
                'users.name',
                'users.email',
            ])
            ->selectRaw('SUM(wallet_ledgers.amount) as total_volume')
            ->selectRaw('COUNT(wallet_ledgers.id) as transaction_count')
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('total_volume')
            ->paginate($perPage);
    }
}
