<?php

use App\Modules\Admin\Http\Controllers\AdminReportController;
use App\Modules\Admin\Http\Controllers\AdminWithdrawalController;
use App\Modules\Auth\Enums\PermissionName;
use App\Modules\Auth\Enums\RoleName;
use App\Modules\Ledger\Http\Controllers\Admin\LedgerAuditController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Module Routes
|--------------------------------------------------------------------------
|
| GET  /api/v1/admin/withdrawals/pending
| POST /api/v1/admin/withdrawals/{id}/approve
| POST /api/v1/admin/withdrawals/{id}/reject
| GET  /api/v1/admin/reports/wallet-balance
| GET  /api/v1/admin/reports/failed-transactions
| GET  /api/v1/admin/reports/processed-withdrawals
|
*/

Route::prefix('admin')->middleware(['jwt.auth', 'auth.active', 'role:'.RoleName::Admin->value])->group(function (): void {
    Route::prefix('ledger')->group(function (): void {
        Route::get('audit', [LedgerAuditController::class, 'index']);
        Route::get('transactions/{transactionUuid}', [LedgerAuditController::class, 'traceTransaction'])
            ->whereUuid('transactionUuid');
        Route::get('references/{referenceType}/{referenceId}', [LedgerAuditController::class, 'traceReference'])
            ->whereNumber('referenceId');
        Route::get('wallets/{wallet}/summary', [LedgerAuditController::class, 'summarize'])
            ->whereNumber('wallet');
    });

    Route::prefix('withdrawals')->group(function (): void {
        Route::get('pending', [AdminWithdrawalController::class, 'pending']);

        Route::middleware('permission:'.PermissionName::WithdrawalsProcess->value)->group(function (): void {
            Route::post('{id}/approve', [AdminWithdrawalController::class, 'approve'])->whereNumber('id');
            Route::post('{id}/reject', [AdminWithdrawalController::class, 'reject'])->whereNumber('id');
        });
    });

    Route::prefix('reports')->group(function (): void {
        Route::get('wallet-balance', [AdminReportController::class, 'walletBalance']);
        Route::get('failed-transactions', [AdminReportController::class, 'failedTransactions']);
        Route::get('processed-withdrawals', [AdminReportController::class, 'processedWithdrawals']);
        Route::get('top-users-volume', [AdminReportController::class, 'topUsersVolume']);
    });
});
