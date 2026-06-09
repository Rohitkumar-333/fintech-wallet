<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    require __DIR__.'/api/auth.php';
    require __DIR__.'/api/wallet.php';
    require __DIR__.'/api/ledger.php';
    require __DIR__.'/api/orders.php';
    require __DIR__.'/api/withdrawals.php';
    require __DIR__.'/api/admin.php';
});
