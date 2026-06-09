<?php

namespace App\Modules\Auth\Enums;

enum PermissionName: string
{
    case WalletsView = 'wallets.view';
    case WalletsTopup = 'wallets.topup';
    case WalletsViewLedger = 'wallets.view-ledger';
    case OrdersCreate = 'orders.create';
    case OrdersView = 'orders.view';
    case WithdrawalsCreate = 'withdrawals.create';
    case WithdrawalsView = 'withdrawals.view';
    case WithdrawalsProcess = 'withdrawals.process';
    case ProductsManage = 'products.manage';
    case AdminAccess = 'admin.access';
}
