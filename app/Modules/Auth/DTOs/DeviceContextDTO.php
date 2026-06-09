<?php

namespace App\Modules\Auth\DTOs;

final readonly class DeviceContextDTO
{
    public function __construct(
        public ?string $deviceId,
        public ?string $deviceName,
        public ?string $userAgent,
        public ?string $ipAddress,
    ) {}
}
