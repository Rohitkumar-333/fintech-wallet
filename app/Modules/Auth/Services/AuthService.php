<?php

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Auth\DTOs\DeviceContextDTO;
use App\Modules\Auth\DTOs\TokenResponseDTO;
use App\Modules\Auth\Enums\RoleName;
use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Exceptions\AccountSuspendedException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthService
{
    public function __construct(
        private readonly DeviceTrackingService $deviceTrackingService,
    ) {}

    public function register(array $credentials, DeviceContextDTO $device): TokenResponseDTO
    {
        return DB::transaction(function () use ($credentials, $device) {
            $user = User::query()->create([
                'name' => $credentials['name'],
                'email' => $credentials['email'],
                'password' => $credentials['password'],
                'status' => UserStatus::Active,
            ]);

            $user->assignRole(RoleName::User->value);

            return $this->issueTokenForUser($user, $device, trackAsLogin: true);
        });
    }

    public function login(array $credentials, DeviceContextDTO $device): TokenResponseDTO
    {
        $user = User::query()->where('email', $credentials['email'])->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            throw new AuthenticationException('Invalid credentials.');
        }

        $this->ensureUserIsActive($user);

        return $this->issueTokenForUser($user, $device, trackAsLogin: true);
    }

    public function refresh(): TokenResponseDTO
    {
        try {
            $token = JWTAuth::parseToken()->refresh();
        } catch (JWTException) {
            throw new AuthenticationException('Token refresh failed.');
        }

        $user = Auth::guard('api')->setToken($token)->user();

        $this->ensureUserIsActive($user);

        $payload = JWTAuth::setToken($token)->getPayload();
        $deviceId = (string) ($payload->get('device_id') ?? $this->deviceTrackingService->generateDeviceId());

        $this->deviceTrackingService->touchDevice($user, $deviceId, $payload);

        return $this->buildTokenResponse($token, $deviceId);
    }

    public function logout(): void
    {
        $user = Auth::guard('api')->user();

        if ($user === null) {
            return;
        }

        $payload = Auth::guard('api')->payload();
        $deviceId = $payload->get('device_id');

        Auth::guard('api')->logout();

        $this->deviceTrackingService->deactivateDevice($user, is_string($deviceId) ? $deviceId : null);
    }

    private function issueTokenForUser(
        User $user,
        DeviceContextDTO $device,
        bool $trackAsLogin,
    ): TokenResponseDTO {
        $this->ensureUserIsActive($user);

        $resolvedDevice = new DeviceContextDTO(
            deviceId: $this->deviceTrackingService->resolveDeviceId(
                $device->deviceId,
                $device->userAgent,
                $device->ipAddress,
            ),
            deviceName: $device->deviceName,
            userAgent: $device->userAgent,
            ipAddress: $device->ipAddress,
        );

        $token = Auth::guard('api')
            ->claims(['device_id' => $resolvedDevice->deviceId])
            ->login($user);

        $payload = JWTAuth::setToken($token)->getPayload();

        if ($trackAsLogin) {
            $this->deviceTrackingService->trackLogin($user, $resolvedDevice, $payload);
        }

        return $this->buildTokenResponse($token, $resolvedDevice->deviceId);
    }

    private function buildTokenResponse(string $token, string $deviceId): TokenResponseDTO
    {
        return new TokenResponseDTO(
            accessToken: $token,
            tokenType: 'bearer',
            expiresIn: (int) config('jwt.ttl', 60) * 60,
            deviceId: $deviceId,
        );
    }

    private function ensureUserIsActive(User $user): void
    {
        if ($user->status === UserStatus::Suspended) {
            throw AccountSuspendedException::forUser($user->id);
        }
    }
}
