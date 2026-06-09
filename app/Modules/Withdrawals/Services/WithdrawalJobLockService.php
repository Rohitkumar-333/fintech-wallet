<?php

namespace App\Modules\Withdrawals\Services;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

class WithdrawalJobLockService
{
    public function key(int $withdrawalId): string
    {
        return sprintf(
            config('fintech.redis.keys.withdrawal_job_lock', 'lock:withdrawal:%d'),
            $withdrawalId,
        );
    }

    public function execute(int $withdrawalId, callable $callback): void
    {
        $lock = Cache::lock(
            $this->key($withdrawalId),
            (int) config('fintech.withdrawal.job_lock_ttl', 120),
        );

        try {
            $lock->block(5, $callback);
        } catch (LockTimeoutException) {
            // Another worker holds the lock — safe no-op for duplicate prevention.
        }
    }
}
