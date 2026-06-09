<?php

namespace App\Modules\Withdrawals\Contracts;

use App\Modules\Withdrawals\Models\Withdrawal;

interface PayoutProcessorInterface
{
    public function process(Withdrawal $withdrawal): PayoutResult;
}
