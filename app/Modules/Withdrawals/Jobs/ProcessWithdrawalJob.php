<?php

namespace App\Modules\Withdrawals\Jobs;

use App\Jobs\BaseJob;
use App\Modules\Withdrawals\Services\WithdrawalProcessorService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Throwable;

class ProcessWithdrawalJob extends BaseJob implements ShouldBeUnique, ShouldQueueAfterCommit
{
    public function __construct(
        public readonly int $withdrawalId,
    ) {
        parent::__construct();
        $this->onConnection(config('queue.default'));
        $this->onQueue(config('fintech.withdrawal.processing_queue', 'critical'));
    }

    public function uniqueId(): string
    {
        return 'withdrawal:'.$this->withdrawalId;
    }

    public function uniqueFor(): int
    {
        return (int) config('fintech.withdrawal.unique_for', 3600);
    }

    public function handle(WithdrawalProcessorService $processor): void
    {
        $processor->process($this->withdrawalId, $this->attempts());
    }

    public function failed(?Throwable $exception): void
    {
        parent::failed($exception);

        if ($exception === null) {
            return;
        }

        app(WithdrawalProcessorService::class)->handleExhaustedRetries($this->withdrawalId, $exception);
    }
}
