<?php

namespace App\Modules\Idempotency\Http\Middleware;

use App\Modules\Idempotency\Services\IdempotencyService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnsureIdempotency
{
    public function __construct(
        private readonly IdempotencyService $idempotencyService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->idempotencyService->requiresIdempotency($request)) {
            return $next($request);
        }

        $context = $this->idempotencyService->begin($request);

        if ($context->isReplay) {
            return response()->json($context->replayPayload, $context->replayStatus ?? 200);
        }

        try {
            $response = $next($request);

            if ($response instanceof JsonResponse) {
                if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                    $this->idempotencyService->complete($context->record, $response);
                } else {
                    $this->idempotencyService->fail($context->record);
                }
            }

            return $response;
        } catch (Throwable $exception) {
            $this->idempotencyService->fail($context->record);

            throw $exception;
        }
    }
}
