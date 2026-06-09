<?php

namespace App\Modules\Withdrawals\Services;

use App\Modules\Withdrawals\Contracts\PayoutProcessorInterface;
use App\Modules\Withdrawals\Contracts\PayoutResult;
use App\Modules\Withdrawals\Models\Withdrawal;

class SimulatedPayoutProcessor implements PayoutProcessorInterface
{
    public function process(Withdrawal $withdrawal): PayoutResult
    {
        if (($withdrawal->payout_details['simulate_exception'] ?? false) === true) {
            throw new \RuntimeException('Simulated transient payout processor exception.');
        }

        if (($withdrawal->payout_details['simulate_failure'] ?? false) === true) {
            return PayoutResult::failed('Simulated payout processor failure.');
        }

        return PayoutResult::success();
    }
}
