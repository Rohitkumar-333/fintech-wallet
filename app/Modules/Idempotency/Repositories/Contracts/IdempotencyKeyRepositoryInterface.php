<?php

namespace App\Modules\Idempotency\Repositories\Contracts;

use App\Modules\Idempotency\Models\IdempotencyKey;

interface IdempotencyKeyRepositoryInterface
{
    public function findForUpdate(int $userId, string $key, string $route): ?IdempotencyKey;

    public function create(array $attributes): IdempotencyKey;

    public function markCompleted(IdempotencyKey $record, array $responsePayload, int $responseStatus): IdempotencyKey;

    public function markFailed(IdempotencyKey $record): IdempotencyKey;

    public function markProcessing(IdempotencyKey $record, string $requestHash, \DateTimeInterface $expiresAt): IdempotencyKey;
}
