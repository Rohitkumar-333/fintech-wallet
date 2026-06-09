<?php

namespace App\Modules\Idempotency\Repositories\Eloquent;

use App\Modules\Idempotency\Enums\IdempotencyStatus;
use App\Modules\Idempotency\Models\IdempotencyKey;
use App\Modules\Idempotency\Repositories\Contracts\IdempotencyKeyRepositoryInterface;

class IdempotencyKeyRepository implements IdempotencyKeyRepositoryInterface
{
    public function findForUpdate(int $userId, string $key, string $route): ?IdempotencyKey
    {
        return IdempotencyKey::query()
            ->where('user_id', $userId)
            ->where('key', $key)
            ->where('route', $route)
            ->lockForUpdate()
            ->first();
    }

    public function create(array $attributes): IdempotencyKey
    {
        return IdempotencyKey::query()->create($attributes);
    }

    public function markCompleted(IdempotencyKey $record, array $responsePayload, int $responseStatus): IdempotencyKey
    {
        $record->update([
            'response_payload' => $responsePayload,
            'response_status' => $responseStatus,
            'status' => IdempotencyStatus::Completed,
            'locked_at' => null,
        ]);

        return $record->fresh();
    }

    public function markFailed(IdempotencyKey $record): IdempotencyKey
    {
        $record->update([
            'status' => IdempotencyStatus::Failed,
            'locked_at' => null,
        ]);

        return $record->fresh();
    }

    public function markProcessing(IdempotencyKey $record, string $requestHash, \DateTimeInterface $expiresAt): IdempotencyKey
    {
        $record->update([
            'request_hash' => $requestHash,
            'status' => IdempotencyStatus::Processing,
            'locked_at' => now(),
            'expires_at' => $expiresAt,
            'response_payload' => null,
            'response_status' => null,
        ]);

        return $record->fresh();
    }
}
