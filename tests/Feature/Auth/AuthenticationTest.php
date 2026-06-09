<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Modules\Auth\Enums\RoleName;
use App\Modules\Auth\Enums\UserStatus;
use App\Modules\Auth\Models\UserDevice;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_user_can_register(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'device_id' => 'device-abc-123',
            'device_name' => 'iPhone 15',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'jane@example.com')
            ->assertJsonPath('data.user.roles.0', RoleName::User->value)
            ->assertJsonStructure([
                'data' => [
                    'user' => ['id', 'name', 'email', 'status', 'roles', 'permissions'],
                    'token' => ['access_token', 'token_type', 'expires_in', 'device_id'],
                ],
            ]);

        $this->assertDatabaseHas('users', ['email' => 'jane@example.com']);
        $this->assertDatabaseHas('user_devices', [
            'device_id' => 'device-abc-123',
            'device_name' => 'iPhone 15',
            'is_active' => true,
        ]);
    }

    public function test_user_can_login(): void
    {
        User::factory()->create([
            'email' => 'login@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'login@example.com',
            'password' => 'password123',
            'device_id' => 'device-login-1',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.token.device_id', 'device-login-1')
            ->assertJsonPath('data.user.email', 'login@example.com');

        $this->assertDatabaseHas('user_devices', [
            'device_id' => 'device-login-1',
            'is_active' => true,
        ]);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'user@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertUnauthorized();
    }

    public function test_suspended_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'suspended@example.com',
            'password' => 'password123',
            'status' => UserStatus::Suspended,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'suspended@example.com',
            'password' => 'password123',
        ]);

        $response->assertForbidden();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)
            ->postJson('/api/v1/auth/logout');

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('user_devices', [
            'device_id' => 'test-device',
            'is_active' => false,
        ]);
    }

    public function test_user_can_refresh_token(): void
    {
        $token = $this->loginAndGetToken();

        $response = $this->withToken($token)
            ->postJson('/api/v1/auth/refresh');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'token' => ['access_token', 'token_type', 'expires_in', 'device_id'],
                ],
            ]);

        $newToken = $response->json('data.token.access_token');
        $this->assertNotSame($token, $newToken);
    }

    public function test_logout_requires_authentication(): void
    {
        $response = $this->postJson('/api/v1/auth/logout');

        $response->assertUnauthorized();
    }

    public function test_login_is_rate_limited(): void
    {
        RateLimiter::clear('auth-login');

        User::factory()->create([
            'email' => 'rate@example.com',
            'password' => 'password123',
        ]);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'rate@example.com',
                'password' => 'wrong-password',
            ]);
        }

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'rate@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(429);
    }

    public function test_device_is_tracked_without_explicit_device_id(): void
    {
        User::factory()->create([
            'email' => 'nodevice@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'nodevice@example.com',
            'password' => 'password123',
        ], ['User-Agent' => 'PHPUnit Test Agent']);

        $response->assertOk();

        $deviceId = $response->json('data.token.device_id');
        $this->assertNotEmpty($deviceId);

        $this->assertSame(1, UserDevice::query()->where('device_id', $deviceId)->count());
    }

    private function loginAndGetToken(): string
    {
        User::factory()->create([
            'email' => 'auth@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'auth@example.com',
            'password' => 'password123',
            'device_id' => 'test-device',
        ]);

        return $response->json('data.token.access_token');
    }
}
