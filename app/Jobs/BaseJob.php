<?php

namespace App\Jobs;

use App\Modules\Logging\Services\StructuredLogger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Base job for fintech async processing.
 *
 * - Max 3 retries with exponential backoff
 * - after_commit enabled on redis queue connection
 * - Override uniqueId() when implementing ShouldBeUnique
 */
abstract class BaseJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    /** @var array<int, int> */
    public array $backoff;

    public int $timeout;

    public function __construct()
    {
        $this->tries = (int) config('fintech.job.max_tries', 3);
        $this->backoff = config('fintech.job.backoff', [10, 60, 300]);
        $this->timeout = (int) config('fintech.job.timeout', 120);
        $this->onConnection('redis');
        $this->onQueue(config('fintech.queues.default', 'default'));
    }

    public function failed(?Throwable $exception): void
    {
        app(StructuredLogger::class)->error(
            config('monitoring.channels.errors', 'errors'),
            'queue.job.exhausted',
            [
                'job' => static::class,
                'exception' => $exception?->getMessage(),
            ],
        );
    }
}
