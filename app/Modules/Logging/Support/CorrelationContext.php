<?php

namespace App\Modules\Logging\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;

final class CorrelationContext
{
    public const ATTRIBUTE = 'correlation_id';

    public const CONTEXT_KEY = 'correlation_id';

    public function resolve(Request $request): string
    {
        $header = config('monitoring.correlation_header', 'X-Correlation-ID');
        $incoming = $request->header($header);

        if (is_string($incoming) && $incoming !== '' && Str::isUuid($incoming)) {
            return $incoming;
        }

        return (string) Str::uuid();
    }

    public function bind(Request $request, string $correlationId): void
    {
        $request->attributes->set(self::ATTRIBUTE, $correlationId);
        Context::add(self::CONTEXT_KEY, $correlationId);
    }

    public function id(): ?string
    {
        if (app()->bound('request')) {
            $fromRequest = request()->attributes->get(self::ATTRIBUTE);

            if (is_string($fromRequest) && $fromRequest !== '') {
                return $fromRequest;
            }
        }

        $fromContext = Context::get(self::CONTEXT_KEY);

        return is_string($fromContext) && $fromContext !== '' ? $fromContext : null;
    }
}
