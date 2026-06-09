<?php

namespace App\Modules\Admin\Repositories\Contracts;

use App\Modules\Admin\DTOs\WalletBalanceReportDTO;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AdminReportRepositoryInterface
{
    public function aggregateWalletBalances(): WalletBalanceReportDTO;

    public function paginateFailedTransactions(int $perPage = 15): LengthAwarePaginator;

    public function paginateProcessedWithdrawals(int $perPage = 15): LengthAwarePaginator;

    public function paginateTopUsersByVolume(int $perPage = 15): LengthAwarePaginator;
}
