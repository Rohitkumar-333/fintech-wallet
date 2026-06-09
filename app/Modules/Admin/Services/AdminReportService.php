<?php

namespace App\Modules\Admin\Services;

use App\Modules\Admin\DTOs\WalletBalanceReportDTO;
use App\Modules\Admin\Repositories\Contracts\AdminReportRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AdminReportService
{
    public function __construct(
        private readonly AdminReportRepositoryInterface $adminReportRepository,
    ) {}

    public function walletBalance(): WalletBalanceReportDTO
    {
        return $this->adminReportRepository->aggregateWalletBalances();
    }

    public function failedTransactions(int $perPage = 15): LengthAwarePaginator
    {
        return $this->adminReportRepository->paginateFailedTransactions($perPage);
    }

    public function processedWithdrawals(int $perPage = 15): LengthAwarePaginator
    {
        return $this->adminReportRepository->paginateProcessedWithdrawals($perPage);
    }

    public function topUsersVolume(int $perPage = 15): LengthAwarePaginator
    {
        return $this->adminReportRepository->paginateTopUsersByVolume($perPage);
    }
}
