<?php

namespace App\Modules\Logging\Services;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class ErrorLogService
{
    public function __construct(
        private readonly StructuredLogger $structuredLogger,
    ) {}

    public function report(Throwable $exception): void
    {
        if ($this->shouldSkip($exception)) {
            return;
        }

        $status = $exception instanceof HttpExceptionInterface
            ? $exception->getStatusCode()
            : 500;

        $this->structuredLogger->error(
            config('monitoring.channels.errors', 'errors'),
            'application.exception',
            [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'status' => $status,
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'user_id' => auth('api')->id(),
                'trace' => collect($exception->getTrace())->take(5)->map(
                    fn (array $frame) => sprintf(
                        '%s:%s',
                        $frame['file'] ?? 'unknown',
                        $frame['line'] ?? '?',
                    ),
                )->values()->all(),
            ],
        );
    }

    private function shouldSkip(Throwable $exception): bool
    {
        if ($exception instanceof ValidationException) {
            return true;
        }

        if ($exception instanceof AuthenticationException) {
            return true;
        }

        if ($exception instanceof HttpResponseException) {
            return true;
        }

        if ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() < 500) {
            return true;
        }

        return Str::contains($exception->getMessage(), [
            'No query results for model',
        ]);
    }
}
