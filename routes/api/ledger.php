<?php

use App\Modules\Auth\Enums\PermissionName;
use App\Modules\Ledger\Http\Controllers\LedgerController;
use Illuminate\Support\Facades\Route;

Route::prefix('ledger')->middleware(['jwt.auth', 'auth.active'])->group(function (): void {
    Route::get('transactions/{transactionUuid}', [LedgerController::class, 'traceTransaction'])
        ->middleware('permission:'.PermissionName::WalletsViewLedger->value)
        ->whereUuid('transactionUuid');

    Route::get('references/{referenceType}/{referenceId}', [LedgerController::class, 'traceReference'])
        ->middleware('permission:'.PermissionName::WalletsViewLedger->value)
        ->whereNumber('referenceId');

    Route::get('summary', [LedgerController::class, 'summarize'])
        ->middleware('permission:'.PermissionName::WalletsViewLedger->value);

    Route::get('wallets/{wallet}/summary', [LedgerController::class, 'summarize'])
        ->middleware('permission:'.PermissionName::WalletsViewLedger->value)
        ->whereNumber('wallet');
});
