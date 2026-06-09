<?php

namespace App\Modules\Logging\Services;

use App\Modules\Logging\Repositories\Contracts\ApiLogRepositoryInterface;
use App\Modules\Logging\Support\CorrelationContext;
use App\Modules\Logging\Support\SensitiveDataRedactor;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ApiLogService
{
    public function __construct(
        private readonly ApiLogRepositoryInterface $apiLogRepository,
        private readonly StructuredLogger $structuredLogger,
        private readonly SensitiveDataRedactor $redactor,
        private readonly CorrelationContext $correlationContext,
    ) {}

    public function record(Request $request, Response $response, float $startedAt): void
    {
        if (! config('monitoring.api.enabled', true)) {
            return;
        }

        if ($this->shouldSkip($request)) {
            return;
        }

        $status = $response->getStatusCode();

        if ($status < 400 && ! config('monitoring.api.log_successful', true)) {
            return;
        }

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
        $requestBody = $this->decodeJson($this->redactor->truncate($request->getContent()));
        $responseBody = $this->decodeJson($this->redactor->truncate($response->getContent()));

        $record = [
            'correlation_id' => $this->correlationContext->id(),
            'user_id' => $request->user('api')?->id,
            'method' => $request->method(),
            'path' => trim($request->path(), '/'),
            'ip_address' => $request->ip(),
            'user_agent' => $this->redactor->truncate($request->userAgent()),
            'idempotency_key' => $request->header(config('idempotency.header', 'Idempotency-Key')),
            'request_headers' => $this->redactor->redactHeaders($this->collectHeaders($request)),
            'request_body' => $this->redactor->redact($requestBody),
            'response_status' => $status,
            'response_body' => $this->redactor->redact($responseBody),
            'duration_ms' => $durationMs,
            'created_at' => now(),
        ];

        $this->apiLogRepository->create($record);

        $this->structuredLogger->info(
            config('monitoring.channels.api', 'api'),
            'api.request.completed',
            [
                'method' => $record['method'],
                'path' => $record['path'],
                'status' => $status,
                'duration_ms' => $durationMs,
                'user_id' => $record['user_id'],
                'idempotency_key' => $record['idempotency_key'],
            ],
        );
    }

    private function shouldSkip(Request $request): bool
    {
        $path = trim($request->path(), '/');

        foreach (config('monitoring.api.skip_paths', []) as $pattern) {
            if ($request->is($pattern) || $path === trim($pattern, '/')) {
                return true;
            }
        }

        return false;
    }

    private function collectHeaders(Request $request): array
    {
        $headers = [];

        foreach ($request->headers->all() as $name => $values) {
            $headers[$name] = count($values) === 1 ? $values[0] : $values;
        }

        return $headers;
    }

    private function decodeJson(?string $payload): ?array
    {
        if ($payload === null || $payload === '') {
            return null;
        }

        $decoded = json_decode($payload, true);

        return is_array($decoded) ? $decoded : ['raw' => $payload];
    }
}
