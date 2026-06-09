<?php

namespace Tests\Feature\Wallet;

use App\Models\User;
use App\Modules\Ledger\Models\WalletLedger;
use App\Modules\Wallet\Enums\WalletStatus;
use App\Modules\Wallet\Models\Wallet;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_user_can_get_wallet_balance(): void
    {
        $token = $this->authenticateUser();

        $this->withToken($token)
            ->getJson('/api/v1/wallets/balance')
            ->assertOk()
            ->assertJsonPath('data.available_balance', '0.0000')
            ->assertJsonPath('data.locked_balance', '0.0000')
            ->assertJsonPath('data.total_balance', '0.0000');
    }

    public function test_topup_creates_ledger_entry_and_updates_balance(): void
    {
        $token = $this->authenticateUser();
        $idempotencyKey = (string) Str::uuid();

        $response = $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/wallets/topup', ['amount' => '100.5000']);

        $response->assertCreated()
            ->assertJsonPath('data.available_balance', '100.5000')
            ->assertJsonPath('data.ledger.debit_credit', 'credit')
            ->assertJsonPath('data.ledger.amount', '100.5000')
            ->assertJsonPath('data.ledger.closing_balance', '100.5000');

        $this->assertDatabaseHas('wallets', [
            'available_balance' => '100.5000',
            'version' => 1,
        ]);

        $this->assertSame(1, WalletLedger::query()->count());
    }

    public function test_topup_is_idempotent(): void
    {
        $token = $this->authenticateUser();
        $idempotencyKey = (string) Str::uuid();

        $first = $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/wallets/topup', ['amount' => '50.0000']);

        $second = $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/wallets/topup', ['amount' => '50.0000']);

        $first->assertCreated();
        $second->assertCreated();

        $this->assertSame(
            $first->json('data.transaction_uuid'),
            $second->json('data.transaction_uuid'),
        );

        $this->assertSame(1, WalletLedger::query()->count());
        $this->assertDatabaseHas('wallets', ['available_balance' => '50.0000']);
    }

    public function test_topup_requires_idempotency_key(): void
    {
        $token = $this->authenticateUser();

        $this->withToken($token)
            ->postJson('/api/v1/wallets/topup', ['amount' => '10.0000'])
            ->assertStatus(400);
    }

    public function test_topup_rejects_same_key_with_different_payload(): void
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

    public function test_user_can_view_wallet_history(): void
    {
        $token = $this->authenticateUser();
        $idempotencyKey = (string) Str::uuid();

        $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/wallets/topup', ['amount' => '25.0000'])
            ->assertCreated();

        $this->withToken($token)
            ->getJson('/api/v1/wallets/history')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.amount', '25.0000');
    }

    public function test_frozen_wallet_rejects_topup(): void
    {
        $user = User::factory()->create([
            'email' => 'frozen@example.com',
            'password' => 'password123',
        ]);

        Wallet::query()->create([
            'user_id' => $user->id,
            'available_balance' => '10.0000',
            'locked_balance' => '0.0000',
            'version' => 0,
            'status' => WalletStatus::Frozen,
            'currency' => 'USD',
        ]);

        $token = $this->loginToken('frozen@example.com');

        $this->withToken($token)
            ->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson('/api/v1/wallets/topup', ['amount' => '5.0000'])
            ->assertForbidden();
    }

    public function test_user_cannot_access_another_users_wallet_balance(): void
    {
        $token = $this->authenticateUser();

        $otherUser = User::factory()->create();
        $otherWallet = Wallet::query()->create([
            'user_id' => $otherUser->id,
            'available_balance' => '0.0000',
            'locked_balance' => '0.0000',
            'version' => 0,
            'status' => WalletStatus::Active,
            'currency' => 'USD',
        ]);

        $this->withToken($token)
            ->getJson("/api/v1/wallets/{$otherWallet->id}/balance")
            ->assertForbidden();
    }

    private function authenticateUser(): string
    {
        User::factory()->create([
            'email' => 'wallet@example.com',
            'password' => 'password123',
        ]);

        return $this->loginToken('wallet@example.com');
    }

    private function loginToken(string $email): string
    {
        return $this->postJson('/api/v1/auth/login', [
            'email' => $email,
            'password' => 'password123',
        ])->json('data.token.access_token');
    }
}
