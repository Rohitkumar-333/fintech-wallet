<?php

namespace App\Modules\Logging\Http\Middleware;

use App\Modules\Logging\Support\CorrelationContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AssignCorrelationId
{
    public function __construct(
        private readonly CorrelationContext $correlationContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $correlationId = $this->correlationContext->resolve($request);
        $this->correlationContext->bind($request, $correlationId);

        $response = $next($request);

        $response->headers->set(
            config('monitoring.correlation_header', 'X-Correlation-ID'),
            $correlationId,
        );

        return $response;
    }
}
