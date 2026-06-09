<?php

namespace App\Modules\Logging\Listeners;

use App\Modules\Logging\Services\StructuredLogger;
use App\Modules\Logging\Support\CorrelationContext;
use App\Modules\Withdrawals\Jobs\ProcessWithdrawalJob;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobQueued;

class QueueMonitoringListener
{
    public function __construct(
        private readonly StructuredLogger $structuredLogger,
    ) {}

    public function handleJobQueued(JobQueued $event): void
    {
        $context = $this->baseContext($event->connectionName, $event->queue, null, $event->job);

        if ($context === null) {
            return;
        }

        $this->structuredLogger->info(
            config('monitoring.channels.queue', 'queue'),
            'queue.job.queued',
            $context,
        );
    }

    public function handleJobProcessing(JobProcessing $event): void
    {
        $context = $this->baseContext(
            $event->connectionName,
            $event->job->getQueue(),
            $event->job->attempts(),
            null,
            $event->job,
        );

        if ($context === null) {
            return;
        }

        $this->structuredLogger->info(
            config('monitoring.channels.queue', 'queue'),
            'queue.job.processing',
            $context,
        );
    }

    public function handleJobProcessed(JobProcessed $event): void
    {
        $context = $this->baseContext(
            $event->connectionName,
            $event->job->getQueue(),
            $event->job->attempts(),
            null,
            $event->job,
        );

        if ($context === null) {
            return;
        }

        $this->structuredLogger->info(
            config('monitoring.channels.queue', 'queue'),
            'queue.job.processed',
            $context,
        );
    }

    public function handleJobFailed(JobFailed $event): void
    {
        $context = $this->baseContext(
            $event->connectionName,
            $event->job->getQueue(),
            $event->job->attempts(),
            null,
            $event->job,
        );

        if ($context === null) {
            return;
        }

        $this->structuredLogger->error(
            config('monitoring.channels.queue', 'queue'),
            'queue.job.failed',
            array_merge($context, [
                'exception' => $event->exception::class,
                'message' => $event->exception->getMessage(),
            ]),
        );
    }

    private function baseContext(
        ?string $connection,
        ?string $queue,
        ?int $attempt,
        object|null $queuedJob = null,
        Job|null $queueJob = null,
    ): ?array {
        $jobClass = $this->resolveJobClass($queuedJob, $queueJob);

        if ($jobClass === null) {
            return null;
        }

        $context = [
            'job' => $jobClass,
            'connection' => $connection,
            'queue' => $queue,
        ];

        if ($attempt !== null) {
            $context['attempt'] = $attempt;
        }

        $withdrawalId = $this->resolveWithdrawalId($queuedJob, $queueJob);

        if ($withdrawalId !== null) {
            $context['withdrawal_id'] = $withdrawalId;
        }

        return $context;
    }

    private function resolveJobClass(?object $queuedJob, ?Job $queueJob): ?string
    {
        if ($queuedJob !== null) {
            return $queuedJob::class;
        }

        if ($queueJob !== null) {
            $payload = $queueJob->payload();

            return $payload['displayName'] ?? null;
        }

        return null;
    }

    private function resolveWithdrawalId(?object $queuedJob, ?Job $queueJob): ?int
    {
        if ($queuedJob instanceof ProcessWithdrawalJob) {
            return $queuedJob->withdrawalId;
        }

        if ($queueJob === null) {
            return null;
        }

        $payload = $queueJob->payload();
        $command = unserialize($payload['data']['command'] ?? '');

        if ($command instanceof ProcessWithdrawalJob) {
            return $command->withdrawalId;
        }

        return null;
    }
}
