<?php

namespace App\Modules\Ledger\Enums;

enum DebitCredit: string
{
    case Credit = 'credit';
    case Debit = 'debit';
}
