<?php

namespace App\Modules\Ledger\Enums;

enum LedgerStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Failed = 'failed';
    case Reversed = 'reversed';
}
