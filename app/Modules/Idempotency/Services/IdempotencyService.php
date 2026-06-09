<?php

namespace App\Modules\Idempotency\Services;

use App\Models\User;
use App\Modules\Idempotency\DTOs\IdempotencyContextDTO;
use App\Modules\Idempotency\Enums\IdempotencyStatus;
use App\Modules\Idempotency\Exceptions\IdempotencyConflictException;
use App\Modules\Idempotency\Models\IdempotencyKey;
use App\Modules\Idempotency\Repositories\Contracts\IdempotencyKeyRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class IdempotencyService
{
    public function __construct(
        private readonly IdempotencyKeyRepositoryInterface $idempotencyRepository,
    ) {}

    public function begin(Request $request, ?string $route = null): IdempotencyContextDTO
    {
        $user = $request->user('api');

        $key = $this->resolveKey($request);
        $routeKey = $route ?? self::resolveRouteKey($request);
        $requestHash = $this->hashRequest($request);
        $expiresAt = now()->addHours((int) config('idempotency.ttl_hours', 24));

        $context = DB::transaction(function () use ($user, $key, $routeKey, $requestHash, $expiresAt) {
            $record = $this->idempotencyRepository->findForUpdate($user->id, $key, $routeKey);

            if ($record !== null) {
                if ($record->request_hash !== $requestHash) {
                    throw IdempotencyConflictException::duplicateKeyDifferentPayload();
                }

                if ($record->isCompleted() && $record->response_payload !== null && $this->isSuccessStatus($record->response_status ?? 200)) {
                    return IdempotencyContextDTO::replay(
                        $record,
                        $record->response_payload,
                        $record->response_status ?? 200,
                    );
                }

                if ($record->isProcessing()) {
                    throw IdempotencyConflictException::requestInProgress();
                }

                $record = $this->idempotencyRepository->markProcessing($record, $requestHash, $expiresAt);
            } else {
                $record = $this->idempotencyRepository->create([
                    'key' => $key,
                    'user_id' => $user->id,
                    'route' => $routeKey,
                    'request_hash' => $requestHash,
                    'status' => IdempotencyStatus::Processing,
                    'locked_at' => now(),
                    'expires_at' => $expiresAt,
                ]);
            }

            return IdempotencyContextDTO::processing($record);
        });

        $request->attributes->set('idempotency_key', $key);
        $request->attributes->set('idempotency_route', $routeKey);

        return $context;
    }

    public function complete(IdempotencyKey $record, JsonResponse $response): void
    {
        if (! $this->isSuccessStatus($response->getStatusCode())) {
            $this->fail($record);

            return;
        }

        DB::transaction(function () use ($record, $response) {
            $locked = $this->idempotencyRepository->findForUpdate(
                (int) $record->user_id,
                $record->key,
                $record->route,
            );

            if ($locked === null || $locked->id !== $record->id) {
                return;
            }

            $payload = $response->getData(true);

            $this->idempotencyRepository->markCompleted(
                $locked,
                is_array($payload) ? $payload : ['data' => $payload],
                $response->getStatusCode(),
            );
        });
    }

    public function fail(IdempotencyKey $record): void
    {
        DB::transaction(function () use ($record) {
            $locked = $this->idempotencyRepository->findForUpdate(
                (int) $record->user_id,
                $record->key,
                $record->route,
            );

            if ($locked === null || $locked->id !== $record->id) {
                return;
            }

            if ($locked->isCompleted()) {
                return;
            }

            $this->idempotencyRepository->markFailed($locked);
        });
    }

    public function requiresIdempotency(Request $request): bool
    {
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            return false;
        }

        return in_array(self::resolveRouteKey($request), config('idempotency.required_routes', []), true);
    }

    public static function resolveRouteKey(Request $request): string
    {
        return trim($request->path(), '/');
    }

    public function resolveKey(Request $request): string
    {
        $key = $request->header(config('idempotency.header', 'Idempotency-Key'));

        if ($key === null || $key === '') {
            throw IdempotencyConflictException::missingKey();
        }

        return $key;
    }

    public function hashRequest(Request $request): string
    {
        return hash('sha256', $request->getContent());
    }

    private function isSuccessStatus(int $status): bool
    {
        return $status >= 200 && $status < 300;
    }

    public function process(Request $request, string $route, callable $handler): JsonResponse
    {
        $context = $this->begin($request, $route);

        if ($context->isReplay) {
            return response()->json($context->replayPayload, $context->replayStatus ?? 200);
        }

        try {
            $response = $handler();

            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                $this->complete($context->record, $response);
            } else {
                $this->fail($context->record);
            }

            return $response;
        } catch (Throwable $exception) {
            $this->fail($context->record);

            throw $exception;
        }
    }
}
