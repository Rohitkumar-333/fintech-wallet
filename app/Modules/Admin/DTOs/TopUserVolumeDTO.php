<?php

namespace App\Modules\Admin\DTOs;

final readonly class TopUserVolumeDTO
{
    public function __construct(
        public int $userId,
        public string $name,
        public string $email,
        public string $totalVolume,
        public int $transactionCount,
    ) {}
}
