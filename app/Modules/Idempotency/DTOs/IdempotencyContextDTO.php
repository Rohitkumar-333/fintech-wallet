<?php

namespace App\Modules\Idempotency\DTOs;

use App\Modules\Idempotency\Models\IdempotencyKey;

final readonly class IdempotencyContextDTO
{
    private function __construct(
        public IdempotencyKey $record,
        public bool $isReplay,
        public ?array $replayPayload = null,
        public ?int $replayStatus = null,
    ) {}

    public static function processing(IdempotencyKey $record): self
    {
        return new self($record, false);
    }

    public static function replay(IdempotencyKey $record, array $payload, int $status): self
    {
        return new self($record, true, $payload, $status);
    }
}
