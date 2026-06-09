<?php

namespace App\Modules\Withdrawals\Repositories\Contracts;

use App\Models\User;
use App\Modules\Withdrawals\Models\Withdrawal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface WithdrawalRepositoryInterface
{
    public function create(array $attributes): Withdrawal;

    public function findById(int $id): ?Withdrawal;

    public function findByIdempotencyKey(string $idempotencyKey): ?Withdrawal;

    public function findByIdForUser(int $id, User $user): ?Withdrawal;

    public function lockForUpdate(int $id): Withdrawal;

    public function paginateByUser(User $user, int $perPage = 15): LengthAwarePaginator;

    public function sumDailyAmountForUser(User $user): string;

    public function markProcessing(Withdrawal $withdrawal): Withdrawal;

    public function markCompleted(Withdrawal $withdrawal): Withdrawal;

    public function markFailed(Withdrawal $withdrawal): Withdrawal;

    public function resetToPending(Withdrawal $withdrawal): Withdrawal;

    public function findStuckProcessing(int $staleMinutes): Collection;

    public function markFailedFromJob(Withdrawal $withdrawal, string $reason): Withdrawal;

    public function paginatePending(int $perPage = 15): LengthAwarePaginator;

    public function markCancelled(Withdrawal $withdrawal, ?string $reason = null): Withdrawal;
}
