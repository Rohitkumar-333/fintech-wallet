<?php

use App\Modules\Auth\Enums\PermissionName;
use App\Modules\Orders\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('products')->middleware(['jwt.auth', 'auth.active'])->group(function (): void {
    Route::get('/', [\App\Modules\Products\Http\Controllers\ProductController::class, 'index']);
});

Route::prefix('orders')->middleware(['jwt.auth', 'auth.active'])->group(function (): void {
    Route::get('/', [OrderController::class, 'index'])
        ->middleware('permission:'.PermissionName::OrdersView->value);

    Route::get('{order}', [OrderController::class, 'show'])
        ->middleware('permission:'.PermissionName::OrdersView->value)
        ->whereNumber('order');

    Route::post('/', [OrderController::class, 'store'])
        ->middleware(['permission:'.PermissionName::OrdersCreate->value, 'idempotency']);
});
