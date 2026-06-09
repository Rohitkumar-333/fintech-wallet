<?php

namespace Tests\Feature\Idempotency;

use App\Models\User;
use App\Modules\Idempotency\Enums\IdempotencyStatus;
use App\Modules\Idempotency\Models\IdempotencyKey;
use App\Modules\Products\Enums\ProductStatus;
use App\Modules\Products\Models\Product;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class IdempotencyMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_middleware_replays_completed_topup_response(): void
    {
        $token = $this->authenticateUser();
        $idempotencyKey = (string) Str::uuid();

        $first = $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/wallets/topup', ['amount' => '25.0000']);

        $second = $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/wallets/topup', ['amount' => '25.0000']);

        $first->assertCreated();
        $second->assertCreated();

        $this->assertSame($first->json(), $second->json());

        $this->assertDatabaseHas('idempotency_keys', [
            'key' => $idempotencyKey,
            'route' => 'api/v1/wallets/topup',
            'status' => IdempotencyStatus::Completed->value,
        ]);

        $this->assertSame(1, \App\Modules\Ledger\Models\WalletLedger::query()->count());
    }

    public function test_middleware_rejects_missing_idempotency_key_on_protected_route(): void
    {
        $token = $this->authenticateUser();

        $this->withToken($token)
            ->postJson('/api/v1/wallets/topup', ['amount' => '10.0000'])
            ->assertStatus(400);
    }

    public function test_middleware_rejects_same_key_with_different_payload(): void
    {
        $token = $this->authenticateUser();
        $idempotencyKey = (string) Str::uuid();

        $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/wallets/topup', ['amount' => '10.0000'])
            ->assertCreated();

        $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/wallets/topup', ['amount' => '20.0000'])
            ->assertStatus(409);
    }

    public function test_middleware_stores_request_hash_and_response_payload(): void
    {
        $token = $this->authenticateUser();
        $idempotencyKey = (string) Str::uuid();
        $payload = ['amount' => '15.0000'];

        $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/wallets/topup', $payload)
            ->assertCreated();

        $record = IdempotencyKey::query()->where('key', $idempotencyKey)->first();

        $this->assertNotNull($record);
        $this->assertSame(hash('sha256', json_encode($payload)), $record->request_hash);
        $this->assertSame(IdempotencyStatus::Completed, $record->status);
        $this->assertNotNull($record->response_payload);
        $this->assertSame(201, $record->response_status);
    }

    public function test_middleware_protects_order_creation(): void
    {
        $product = Product::query()->create([
            'name' => 'Idempotent Product',
            'price' => '10.0000',
            'inventory_quantity' => 10,
            'reserved_quantity' => 0,
            'status' => ProductStatus::Active,
        ]);

        $token = $this->authenticateUser();
        $this->topup($token, '100.0000');
        $idempotencyKey = (string) Str::uuid();

        $payload = ['items' => [['product_id' => $product->id, 'quantity' => 1]]];

        $first = $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/orders', $payload);

        $second = $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/orders', $payload);

        $first->assertCreated();
        $second->assertCreated();
        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, \App\Modules\Orders\Models\Order::query()->count());
    }

    public function test_does_not_replay_cached_error_response_after_balance_changes(): void
    {
        $product = Product::query()->create([
            'name' => 'Retry Product',
            'price' => '49.9900',
            'inventory_quantity' => 10,
            'reserved_quantity' => 0,
            'status' => ProductStatus::Active,
        ]);

        $token = $this->authenticateUser();
        $idempotencyKey = (string) Str::uuid();

        IdempotencyKey::query()->create([
            'key' => $idempotencyKey,
            'user_id' => User::query()->where('email', 'idempotency@example.com')->value('id'),
            'route' => 'api/v1/orders',
            'request_hash' => hash('sha256', json_encode(['items' => [['product_id' => $product->id, 'quantity' => 1]]])),
            'response_payload' => [
                'success' => false,
                'message' => 'Insufficient funds on wallet 1. Requested: 49.9900, available: 40.0200.',
                'errors' => null,
            ],
            'response_status' => 422,
            'status' => IdempotencyStatus::Completed,
            'expires_at' => now()->addDay(),
        ]);

        $this->topup($token, '100.0000');

        $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/orders', [
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ])
            ->assertCreated();

        $this->assertSame(1, \App\Modules\Orders\Models\Order::query()->count());
    }

    private function authenticateUser(): string
    {
        User::factory()->create([
            'email' => 'idempotency@example.com',
            'password' => 'password123',
        ]);

        return $this->postJson('/api/v1/auth/login', [
            'email' => 'idempotency@example.com',
            'password' => 'password123',
        ])->json('data.token.access_token');
    }

    private function topup(string $token, string $amount): void
    {
        $this->withToken($token)
            ->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson('/api/v1/wallets/topup', ['amount' => $amount])
            ->assertCreated();
    }
}
