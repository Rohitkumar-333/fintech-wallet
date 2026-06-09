<?php

namespace Tests\Feature\Withdrawals;

use App\Models\User;
use App\Modules\Ledger\Enums\LedgerTransactionType;
use App\Modules\Ledger\Models\WalletLedger;
use App\Modules\Withdrawals\Enums\WithdrawalStatus;
use App\Modules\Withdrawals\Models\Withdrawal;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WithdrawalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_user_can_request_withdrawal_and_it_processes_successfully(): void
    {
        $token = $this->authenticateUser();
        $this->topup($token, '200.0000');

        $idempotencyKey = (string) Str::uuid();

        $response = $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/withdrawals', [
                'amount' => '50.0000',
                'payout_details' => $this->payoutDetails(),
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', WithdrawalStatus::Completed->value)
            ->assertJsonPath('data.amount', '50.0000');

        $this->assertDatabaseHas('wallets', [
            'available_balance' => '150.0000',
            'locked_balance' => '0.0000',
        ]);

        $this->assertDatabaseHas('wallet_ledgers', [
            'transaction_type' => LedgerTransactionType::WithdrawalRequest->value,
            'amount' => '50.0000',
        ]);

        $this->assertDatabaseHas('wallet_ledgers', [
            'transaction_type' => LedgerTransactionType::WithdrawalProcessed->value,
            'amount' => '50.0000',
        ]);
    }

    public function test_failed_payout_reverses_locked_funds(): void
    {
        $token = $this->authenticateUser();
        $this->topup($token, '100.0000');

        $response = $this->withToken($token)
            ->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson('/api/v1/withdrawals', [
                'amount' => '25.0000',
                'payout_details' => array_merge($this->payoutDetails(), ['simulate_failure' => true]),
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', WithdrawalStatus::Failed->value);

        $this->assertDatabaseHas('wallets', [
            'available_balance' => '100.0000',
            'locked_balance' => '0.0000',
        ]);

        $this->assertDatabaseHas('wallet_ledgers', [
            'transaction_type' => LedgerTransactionType::WithdrawalReversed->value,
            'amount' => '25.0000',
        ]);
    }

    public function test_withdrawal_rejects_insufficient_balance(): void
    {
        $token = $this->authenticateUser();
        $this->topup($token, '20.0000');

        $this->withToken($token)
            ->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson('/api/v1/withdrawals', [
                'amount' => '50.0000',
                'payout_details' => $this->payoutDetails(),
            ])
            ->assertStatus(422);

        $this->assertDatabaseHas('wallets', [
            'available_balance' => '20.0000',
            'locked_balance' => '0.0000',
        ]);

        $this->assertSame(0, Withdrawal::query()->count());
    }

    public function test_withdrawal_rejects_amount_below_minimum(): void
    {
        $token = $this->authenticateUser();
        $this->topup($token, '100.0000');

        $this->withToken($token)
            ->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson('/api/v1/withdrawals', [
                'amount' => '5.0000',
                'payout_details' => $this->payoutDetails(),
            ])
            ->assertStatus(422);

        $this->assertSame(0, Withdrawal::query()->count());
    }

    public function test_withdrawal_is_idempotent(): void
    {
        $token = $this->authenticateUser();
        $this->topup($token, '100.0000');
        $idempotencyKey = (string) Str::uuid();

        $first = $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/withdrawals', [
                'amount' => '30.0000',
                'payout_details' => $this->payoutDetails(),
            ]);

        $second = $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/withdrawals', [
                'amount' => '30.0000',
                'payout_details' => $this->payoutDetails(),
            ]);

        $first->assertCreated();
        $second->assertCreated();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Withdrawal::query()->count());
        $this->assertDatabaseHas('wallets', ['available_balance' => '70.0000']);
    }

    public function test_withdrawal_retry_after_failed_request_returns_existing_withdrawal(): void
    {
        $token = $this->authenticateUser();
        $this->topup($token, '200.0000');
        $idempotencyKey = 'unique-key-464';

        $user = User::query()->where('email', 'withdraw@example.com')->firstOrFail();
        $wallet = \App\Modules\Wallet\Models\Wallet::query()->where('user_id', $user->id)->firstOrFail();

        $withdrawal = Withdrawal::query()->create([
            'user_id' => $user->id,
            'wallet_id' => $wallet->id,
            'amount' => '100.0000',
            'status' => WithdrawalStatus::Pending,
            'idempotency_key' => $idempotencyKey,
            'transaction_uuid' => (string) Str::uuid(),
            'payout_details' => $this->payoutDetails(),
        ]);

        $wallet->update([
            'available_balance' => '100.0000',
            'locked_balance' => '100.0000',
        ]);

        $payload = [
            'amount' => '100.0000',
            'payout_details' => $this->payoutDetails(),
        ];

        $response = $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/withdrawals', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.id', $withdrawal->id)
            ->assertJsonPath('data.amount', '100.0000');

        $this->assertSame(1, Withdrawal::query()->count());
    }

    public function test_user_can_fetch_withdrawal(): void
    {
        $token = $this->authenticateUser();
        $this->topup($token, '80.0000');

        $created = $this->withToken($token)
            ->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson('/api/v1/withdrawals', [
                'amount' => '20.0000',
                'payout_details' => $this->payoutDetails(),
            ])
            ->assertCreated();

        $withdrawalId = $created->json('data.id');

        $this->withToken($token)
            ->getJson("/api/v1/withdrawals/{$withdrawalId}")
            ->assertOk()
            ->assertJsonPath('data.id', $withdrawalId)
            ->assertJsonPath('data.amount', '20.0000');
    }

    public function test_user_cannot_fetch_another_users_withdrawal(): void
    {
        $token = $this->authenticateUser('owner@example.com');
        $this->topup($token, '100.0000');

        $withdrawalId = $this->withToken($token)
            ->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson('/api/v1/withdrawals', [
                'amount' => '15.0000',
                'payout_details' => $this->payoutDetails(),
            ])
            ->json('data.id');

        User::factory()->create(['email' => 'other@example.com', 'password' => 'password123']);
        $otherToken = $this->loginToken('other@example.com');

        $this->withToken($otherToken)
            ->getJson("/api/v1/withdrawals/{$withdrawalId}")
            ->assertForbidden();
    }

    /** @return array<string, mixed> */
    private function payoutDetails(): array
    {
        return [
            'account_number' => '1234567890',
            'bank_code' => 'CHASE',
            'account_name' => 'Jane Doe',
        ];
    }

    private function authenticateUser(string $email = 'withdraw@example.com'): string
    {
        User::factory()->create([
            'email' => $email,
            'password' => 'password123',
        ]);

        return $this->loginToken($email);
    }

    private function loginToken(string $email): string
    {
        return $this->postJson('/api/v1/auth/login', [
            'email' => $email,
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
