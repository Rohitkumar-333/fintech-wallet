<?php

namespace App\Modules\Logging\Support;

final class SensitiveDataRedactor
{
    private const REDACT_KEYS = [
        'password',
        'password_confirmation',
        'token',
        'access_token',
        'refresh_token',
        'authorization',
        'secret',
        'api_key',
    ];

    public function redact(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        return $this->walk($data);
    }

    public function redactHeaders(array $headers): array
    {
        $redacted = [];

        foreach ($headers as $name => $value) {
            $key = strtolower((string) $name);

            if (in_array($key, ['authorization', 'cookie', 'x-api-key'], true)) {
                $redacted[$name] = '[REDACTED]';

                continue;
            }

            $redacted[$name] = $value;
        }

        return $redacted;
    }

    public function truncate(?string $payload): ?string
    {
        if ($payload === null) {
            return null;
        }

        $max = (int) config('monitoring.api.max_body_length', 8192);

        if (strlen($payload) <= $max) {
            return $payload;
        }

        return substr($payload, 0, $max).'...[truncated]';
    }

    private function walk(array $data): array
    {
        $redacted = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && $this->shouldRedact($key)) {
                $redacted[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $redacted[$key] = $this->walk($value);

                continue;
            }

            if ($key === 'account_number' && is_string($value) && strlen($value) > 4) {
                $redacted[$key] = str_repeat('*', strlen($value) - 4).substr($value, -4);

                continue;
            }

            $redacted[$key] = $value;
        }

        return $redacted;
    }

    private function shouldRedact(string $key): bool
    {
        $normalized = strtolower($key);

        foreach (self::REDACT_KEYS as $redactKey) {
            if ($normalized === $redactKey || str_contains($normalized, $redactKey)) {
                return true;
            }
        }

        return false;
    }
}
