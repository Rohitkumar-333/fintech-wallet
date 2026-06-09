<?php

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Auth\DTOs\DeviceContextDTO;
use App\Modules\Auth\Models\UserDevice;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Payload;

class DeviceTrackingService
{
    public function resolveDeviceId(?string $deviceId, ?string $userAgent, ?string $ipAddress): string
    {
        if ($deviceId !== null && $deviceId !== '') {
            return $deviceId;
        }

        return hash('sha256', ($userAgent ?? 'unknown').'|'.($ipAddress ?? 'unknown'));
    }

    public function trackLogin(User $user, DeviceContextDTO $device, Payload $payload): UserDevice
    {
        return UserDevice::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'device_id' => $device->deviceId,
            ],
            [
                'device_name' => $device->deviceName,
                'user_agent' => $device->userAgent,
                'ip_address' => $device->ipAddress,
                'token_jti' => $payload->get('jti'),
                'last_login_at' => now(),
                'last_used_at' => now(),
                'is_active' => true,
            ],
        );
    }

    public function touchDevice(User $user, string $deviceId, Payload $payload): void
    {
        UserDevice::query()
            ->where('user_id', $user->id)
            ->where('device_id', $deviceId)
            ->update([
                'token_jti' => $payload->get('jti'),
                'last_used_at' => now(),
                'is_active' => true,
            ]);
    }

    public function deactivateDevice(User $user, ?string $deviceId): void
    {
        if ($deviceId === null) {
            return;
        }

        UserDevice::query()
            ->where('user_id', $user->id)
            ->where('device_id', $deviceId)
            ->update([
                'is_active' => false,
                'token_jti' => null,
            ]);
    }

    public function generateDeviceId(): string
    {
        return (string) Str::uuid();
    }
}
