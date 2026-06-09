<?php

namespace App\Modules\Withdrawals\Listeners;

use App\Modules\Withdrawals\Jobs\ProcessWithdrawalJob;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Support\Facades\Log;

class WithdrawalQueueEventListener
{
    public function handleJobQueued(JobQueued $event): void
    {
        $withdrawalId = $this->resolveWithdrawalIdFromQueuedJob($event);

        if ($withdrawalId === null) {
            return;
        }

        Log::channel('daily')->info('Withdrawal job queued.', [
            'job' => ProcessWithdrawalJob::class,
            'connection' => $event->connectionName,
            'queue' => $event->queue,
            'withdrawal_id' => $withdrawalId,
        ]);
    }

    public function handleJobProcessing(JobProcessing $event): void
    {
        $context = $this->contextFromQueueJob($event->job, $event->job->attempts());

        if ($context === null) {
            return;
        }

        Log::channel('daily')->info('Withdrawal job processing.', $context);
    }

    public function handleJobProcessed(JobProcessed $event): void
    {
        $context = $this->contextFromQueueJob($event->job, $event->job->attempts());

        if ($context === null) {
            return;
        }

        Log::channel('daily')->info('Withdrawal job processed.', $context);
    }

    public function handleJobFailed(JobFailed $event): void
    {
        $context = $this->contextFromQueueJob($event->job, $event->job->attempts());

        if ($context === null) {
            return;
        }

        Log::channel('daily')->error('Withdrawal job failed.', array_merge(
            $context,
            ['exception' => $event->exception->getMessage()],
        ));
    }

    private function resolveWithdrawalIdFromQueuedJob(JobQueued $event): ?int
    {
        if ($event->job instanceof ProcessWithdrawalJob) {
            return $event->job->withdrawalId;
        }

        $payload = $event->payload();

        if (($payload['displayName'] ?? '') !== ProcessWithdrawalJob::class) {
            return null;
        }

        $command = unserialize($payload['data']['command'] ?? '');

        return $command instanceof ProcessWithdrawalJob ? $command->withdrawalId : null;
    }

    private function contextFromQueueJob(Job $job, ?int $attempt = null): ?array
    {
        if (! $this->isWithdrawalQueueJob($job)) {
            return null;
        }

        $context = [
            'job' => ProcessWithdrawalJob::class,
            'connection' => $job->getConnectionName(),
            'queue' => $job->getQueue(),
        ];

        if ($attempt !== null) {
            $context['attempt'] = $attempt;
        }

        $withdrawalId = $this->resolveWithdrawalIdFromQueueJob($job);

        if ($withdrawalId !== null) {
            $context['withdrawal_id'] = $withdrawalId;
        }

        return $context;
    }

    private function isWithdrawalQueueJob(Job $job): bool
    {
        $payload = $job->payload();

        return ($payload['displayName'] ?? '') === ProcessWithdrawalJob::class;
    }

    private function resolveWithdrawalIdFromQueueJob(Job $job): ?int
    {
        $payload = $job->payload();
        $command = unserialize($payload['data']['command'] ?? '');

        if ($command instanceof ProcessWithdrawalJob) {
            return $command->withdrawalId;
        }

        return null;
    }
}
