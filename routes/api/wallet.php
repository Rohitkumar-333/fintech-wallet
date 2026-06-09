<?php

use App\Modules\Auth\Enums\PermissionName;
use App\Modules\Wallet\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

Route::prefix('wallets')->middleware(['jwt.auth', 'auth.active'])->group(function (): void {
    Route::get('/', [WalletController::class, 'show'])
        ->middleware('permission:'.PermissionName::WalletsView->value);

    Route::get('balance', [WalletController::class, 'balance'])
        ->middleware('permission:'.PermissionName::WalletsView->value);

    Route::get('{wallet}/balance', [WalletController::class, 'balance'])
        ->middleware('permission:'.PermissionName::WalletsView->value)
        ->whereNumber('wallet');

    Route::get('history', [WalletController::class, 'history'])
        ->middleware('permission:'.PermissionName::WalletsViewLedger->value);

    Route::get('{wallet}/history', [WalletController::class, 'history'])
        ->middleware('permission:'.PermissionName::WalletsViewLedger->value)
        ->whereNumber('wallet');

    Route::post('topup', [WalletController::class, 'topup'])
        ->middleware(['permission:'.PermissionName::WalletsTopup->value, 'idempotency']);
});
