<?php

use App\Modules\Auth\Enums\PermissionName;
use App\Modules\Withdrawals\Http\Controllers\WithdrawalController;
use Illuminate\Support\Facades\Route;

Route::prefix('withdrawals')->middleware(['jwt.auth', 'auth.active'])->group(function (): void {
    Route::get('/', [WithdrawalController::class, 'index'])
        ->middleware('permission:'.PermissionName::WithdrawalsView->value);

    Route::get('{withdrawal}', [WithdrawalController::class, 'show'])
        ->middleware('permission:'.PermissionName::WithdrawalsView->value)
        ->whereNumber('withdrawal');

    Route::post('/', [WithdrawalController::class, 'store'])
        ->middleware(['permission:'.PermissionName::WithdrawalsCreate->value, 'idempotency']);
});
