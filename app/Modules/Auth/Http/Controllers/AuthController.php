<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Models\User;
use App\Modules\Auth\DTOs\DeviceContextDTO;
use App\Modules\Auth\Http\Requests\LoginRequest;
use App\Modules\Auth\Http\Requests\RegisterRequest;
use App\Modules\Auth\Http\Resources\AuthUserResource;
use App\Modules\Auth\Services\AuthService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $token = $this->authService->register(
            credentials: $request->safe()->only(['name', 'email', 'password']),
            device: $this->deviceContext($request),
        );

        $user = User::query()->where('email', $request->input('email'))->firstOrFail();

        return ApiResponse::success([
            'user' => new AuthUserResource($user),
            'token' => $token->toArray(),
        ], 'Registration successful.', 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $token = $this->authService->login(
            credentials: $request->safe()->only(['email', 'password']),
            device: $this->deviceContext($request),
        );

        $user = User::query()->where('email', $request->input('email'))->firstOrFail();

        return ApiResponse::success([
            'user' => new AuthUserResource($user),
            'token' => $token->toArray(),
        ], 'Login successful.');
    }

    public function refresh(Request $request): JsonResponse
    {
        $token = $this->authService->refresh();

        return ApiResponse::success([
            'user' => new AuthUserResource($request->user()),
            'token' => $token->toArray(),
        ], 'Token refreshed.');
    }

    public function logout(): JsonResponse
    {
        $this->authService->logout();

        return ApiResponse::success(null, 'Logged out successfully.');
    }

    private function deviceContext(Request $request): DeviceContextDTO
    {
        return new DeviceContextDTO(
            deviceId: $request->input('device_id'),
            deviceName: $request->input('device_name'),
            userAgent: $request->userAgent(),
            ipAddress: $request->ip(),
        );
    }
}
