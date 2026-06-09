<?php

namespace App\Modules\Idempotency\Exceptions;

use RuntimeException;

class IdempotencyConflictException extends RuntimeException
{
    public static function duplicateKeyDifferentPayload(): self
    {
        return new self('Idempotency-Key was already used with a different request payload.');
    }

    public static function requestInProgress(): self
    {
        return new self('A request with this Idempotency-Key is already being processed.');
    }

    public static function missingKey(): self
    {
        return new self('Idempotency-Key header is required.');
    }
}
