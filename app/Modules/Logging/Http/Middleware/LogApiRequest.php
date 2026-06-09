<?php

namespace App\Modules\Logging\Http\Middleware;

use App\Modules\Logging\Services\ApiLogService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class LogApiRequest
{
    public function __construct(
        private readonly ApiLogService $apiLogService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            $this->apiLogService->record(
                $request,
                new Response('', 500),
                $startedAt,
            );

            throw $exception;
        }

        $this->apiLogService->record($request, $response, $startedAt);

        return $response;
    }
}
