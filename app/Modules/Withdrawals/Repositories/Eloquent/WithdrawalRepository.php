<?php

namespace App\Modules\Withdrawals\Repositories\Eloquent;

use App\Models\User;
use App\Modules\Withdrawals\Enums\WithdrawalStatus;
use App\Modules\Withdrawals\Models\Withdrawal;
use App\Modules\Withdrawals\Repositories\Contracts\WithdrawalRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;

class WithdrawalRepository implements WithdrawalRepositoryInterface
{
    public function create(array $attributes): Withdrawal
    {
        return Withdrawal::query()->create($attributes);
    }

    public function findById(int $id): ?Withdrawal
    {
        return Withdrawal::query()->find($id);
    }

    public function findByIdempotencyKey(string $idempotencyKey): ?Withdrawal
    {
        return Withdrawal::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();
    }

    public function findByIdForUser(int $id, User $user): ?Withdrawal
    {
        return Withdrawal::query()
            ->where('user_id', $user->id)
            ->find($id);
    }

    public function lockForUpdate(int $id): Withdrawal
    {
        $withdrawal = Withdrawal::query()->lockForUpdate()->find($id);

        if ($withdrawal === null) {
            throw (new ModelNotFoundException)->setModel(Withdrawal::class, [$id]);
        }

        return $withdrawal;
    }

    public function paginateByUser(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return Withdrawal::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function sumDailyAmountForUser(User $user): string
    {
        $total = Withdrawal::query()
            ->where('user_id', $user->id)
            ->whereDate('created_at', today())
            ->whereIn('status', [
                WithdrawalStatus::Pending,
                WithdrawalStatus::Processing,
                WithdrawalStatus::Completed,
            ])
            ->sum('amount');

        return number_format((float) $total, 4, '.', '');
    }

    public function markProcessing(Withdrawal $withdrawal): Withdrawal
    {
        $withdrawal->status = WithdrawalStatus::Processing;
        $withdrawal->processing_started_at = now();
        $withdrawal->save();

        return $withdrawal->fresh();
    }

    public function markCompleted(Withdrawal $withdrawal): Withdrawal
    {
        $withdrawal->status = WithdrawalStatus::Completed;
        $withdrawal->save();

        return $withdrawal->fresh();
    }

    public function markFailed(Withdrawal $withdrawal): Withdrawal
    {
        $withdrawal->status = WithdrawalStatus::Failed;
        $withdrawal->retry_count = $withdrawal->retry_count + 1;
        $withdrawal->save();

        return $withdrawal->fresh();
    }

    public function resetToPending(Withdrawal $withdrawal): Withdrawal
    {
        $withdrawal->status = WithdrawalStatus::Pending;
        $withdrawal->processing_started_at = null;
        $withdrawal->save();

        return $withdrawal->fresh();
    }

    public function findStuckProcessing(int $staleMinutes): Collection
    {
        return Withdrawal::query()
            ->where('status', WithdrawalStatus::Processing)
            ->where('processing_started_at', '<', now()->subMinutes($staleMinutes))
            ->orderBy('processing_started_at')
            ->get();
    }

    public function markFailedFromJob(Withdrawal $withdrawal, string $reason): Withdrawal
    {
        $details = $withdrawal->payout_details ?? [];
        $details['job_failure_reason'] = $reason;

        $withdrawal->payout_details = $details;
        $withdrawal->status = WithdrawalStatus::Failed;
        $withdrawal->retry_count = $withdrawal->retry_count + 1;
        $withdrawal->save();

        return $withdrawal->fresh();
    }

    public function paginatePending(int $perPage = 15): LengthAwarePaginator
    {
        return Withdrawal::query()
            ->with([
                'user:id,name,email',
                'wallet:id,user_id,currency',
            ])
            ->where('status', WithdrawalStatus::Pending)
            ->orderBy('created_at')
            ->paginate($perPage);
    }

    public function markCancelled(Withdrawal $withdrawal, ?string $reason = null): Withdrawal
    {
        $details = $withdrawal->payout_details ?? [];

        if ($reason !== null) {
            $details['admin_rejection_reason'] = $reason;
        }

        $withdrawal->payout_details = $details;
        $withdrawal->status = WithdrawalStatus::Cancelled;
        $withdrawal->save();

        return $withdrawal->fresh();
    }
}
