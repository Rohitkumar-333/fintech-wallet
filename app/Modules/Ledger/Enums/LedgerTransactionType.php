<?php

namespace App\Modules\Ledger\Enums;

enum LedgerTransactionType: string
{
    case WalletTopup = 'wallet_topup';
    case OrderPayment = 'order_payment';
    case WithdrawalRequest = 'withdrawal_request';
    case WithdrawalProcessed = 'withdrawal_processed';
    case WithdrawalReversed = 'withdrawal_reversed';
    case Refund = 'refund';
}
