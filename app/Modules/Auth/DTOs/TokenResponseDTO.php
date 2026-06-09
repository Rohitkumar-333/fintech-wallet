<?php

namespace App\Modules\Auth\DTOs;

final readonly class TokenResponseDTO
{
    public function __construct(
        public string $accessToken,
        public string $tokenType,
        public int $expiresIn,
        public string $deviceId,
    ) {}

    public function toArray(): array
    {
        return [
            'access_token' => $this->accessToken,
            'token_type' => $this->tokenType,
            'expires_in' => $this->expiresIn,
            'device_id' => $this->deviceId,
        ];
    }
}
