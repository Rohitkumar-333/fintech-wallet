<?php

namespace App\Modules\Logging\Services;

use App\Modules\Logging\Support\CorrelationContext;
use Illuminate\Support\Facades\Log;

final class StructuredLogger
{
    public function __construct(
        private readonly CorrelationContext $correlationContext,
    ) {}

    public function info(string $channel, string $event, array $context = []): void
    {
        $this->write($channel, 'info', $event, $context);
    }

    public function error(string $channel, string $event, array $context = []): void
    {
        $this->write($channel, 'error', $event, $context);
    }

    public function warning(string $channel, string $event, array $context = []): void
    {
        $this->write($channel, 'warning', $event, $context);
    }

    private function write(string $channel, string $level, string $event, array $context): void
    {
        Log::channel($channel)->{$level}($event, array_merge(
            $this->baseContext(),
            $context,
        ));
    }

    private function baseContext(): array
    {
        return array_filter([
            'correlation_id' => $this->correlationContext->id(),
            'environment' => app()->environment(),
            'logged_at' => now()->toIso8601String(),
        ], fn (mixed $value) => $value !== null && $value !== '');
    }
}
