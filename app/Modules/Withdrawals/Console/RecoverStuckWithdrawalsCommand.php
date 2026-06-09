<?php

namespace App\Modules\Withdrawals\Console;

use App\Modules\Withdrawals\Services\WithdrawalProcessorService;
use Illuminate\Console\Command;

class RecoverStuckWithdrawalsCommand extends Command
{
    protected $signature = 'withdrawals:recover-stuck
                            {--minutes= : Minutes before a processing withdrawal is considered stuck}';

    protected $description = 'Reset stuck processing withdrawals to pending and re-dispatch queue jobs';

    public function handle(WithdrawalProcessorService $processor): int
    {
        $minutes = (int) ($this->option('minutes') ?: config('fintech.withdrawal.stuck_processing_minutes', 30));

        $recovered = $processor->recoverStuck($minutes);

        $this->info("Recovered {$recovered} stuck withdrawal(s).");

        return self::SUCCESS;
    }
}
