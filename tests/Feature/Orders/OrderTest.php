<?php

namespace Tests\Feature\Orders;

use App\Models\User;
use App\Modules\Ledger\Enums\LedgerTransactionType;
use App\Modules\Ledger\Models\WalletLedger;
use App\Modules\Orders\Models\Order;
use App\Modules\Products\Enums\ProductStatus;
use App\Modules\Products\Models\Product;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_user_can_list_active_products(): void
    {
        $product = $this->createProduct('Active Widget', '25.0000', 50);
        $this->createProduct('Inactive Widget', '10.0000', 5, ProductStatus::Inactive);

        $token = $this->authenticateUser();

        $this->withToken($token)
            ->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $product->id)
            ->assertJsonPath('data.items.0.available_quantity', 50);
    }

    public function test_create_order_deducts_wallet_and_inventory(): void
    {
        $product = $this->createProduct('Gadget', '30.0000', 10);
        $token = $this->authenticateUser();
        $this->topup($token, '100.0000');

        $idempotencyKey = (string) Str::uuid();

        $response = $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/orders', [
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 2],
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.total_amount', '60.0000')
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.items.0.unit_price', '30.0000');

        $this->assertDatabaseHas('wallets', ['available_balance' => '40.0000']);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'inventory_quantity' => 8]);
        $this->assertDatabaseHas('wallet_ledgers', [
            'transaction_type' => LedgerTransactionType::OrderPayment->value,
            'amount' => '60.0000',
            'reference_type' => 'order',
        ]);
        $this->assertSame(1, Order::query()->count());
    }

    public function test_create_order_rejects_insufficient_inventory(): void
    {
        $product = $this->createProduct('Limited Stock', '15.0000', 1);
        $token = $this->authenticateUser();
        $this->topup($token, '100.0000');

        $this->withToken($token)
            ->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson('/api/v1/orders', [
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 5],
                ],
            ])
            ->assertStatus(422);

        $this->assertDatabaseHas('wallets', ['available_balance' => '100.0000']);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'inventory_quantity' => 1]);
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(1, WalletLedger::query()->count());
    }

    public function test_create_order_rejects_insufficient_wallet_balance(): void
    {
        $product = $this->createProduct('Expensive Item', '50.0000', 10);
        $token = $this->authenticateUser();
        $this->topup($token, '20.0000');

        $this->withToken($token)
            ->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson('/api/v1/orders', [
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 1],
                ],
            ])
            ->assertStatus(422);

        $this->assertDatabaseHas('wallets', ['available_balance' => '20.0000']);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'inventory_quantity' => 10]);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_create_order_is_idempotent(): void
    {
        $product = $this->createProduct('Repeatable', '10.0000', 10);
        $token = $this->authenticateUser();
        $this->topup($token, '100.0000');
        $idempotencyKey = (string) Str::uuid();

        $first = $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/orders', [
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ]);

        $second = $this->withToken($token)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->postJson('/api/v1/orders', [
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ]);

        $first->assertCreated();
        $second->assertCreated();

        $this->assertSame(
            $first->json('data.id'),
            $second->json('data.id'),
        );

        $this->assertSame(1, Order::query()->count());
        $this->assertDatabaseHas('wallets', ['available_balance' => '90.0000']);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'inventory_quantity' => 9]);
    }

    public function test_user_can_fetch_order(): void
    {
        $product = $this->createProduct('Fetchable', '12.0000', 5);
        $token = $this->authenticateUser();
        $this->topup($token, '50.0000');

        $created = $this->withToken($token)
            ->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson('/api/v1/orders', [
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ])
            ->assertCreated();

        $orderId = $created->json('data.id');

        $this->withToken($token)
            ->getJson("/api/v1/orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('data.id', $orderId)
            ->assertJsonPath('data.total_amount', '12.0000');
    }

    public function test_user_cannot_fetch_another_users_order(): void
    {
        $product = $this->createProduct('Private Order Item', '5.0000', 5);
        $ownerToken = $this->authenticateUser('owner@example.com');
        $this->topup($ownerToken, '50.0000');

        $orderId = $this->withToken($ownerToken)
            ->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson('/api/v1/orders', [
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ])
            ->json('data.id');

        User::factory()->create(['email' => 'other@example.com', 'password' => 'password123']);
        $otherToken = $this->loginToken('other@example.com');

        $this->withToken($otherToken)
            ->getJson("/api/v1/orders/{$orderId}")
            ->assertForbidden();
    }

    public function test_create_order_rejects_inactive_product(): void
    {
        $product = $this->createProduct('Archived', '20.0000', 5, ProductStatus::Inactive);
        $token = $this->authenticateUser();
        $this->topup($token, '100.0000');

        $this->withToken($token)
            ->withHeader('Idempotency-Key', (string) Str::uuid())
            ->postJson('/api/v1/orders', [
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ])
            ->assertStatus(422);

        $this->assertSame(0, Order::query()->count());
        $this->assertDatabaseHas('wallets', ['available_balance' => '100.0000']);
    }

    private function createProduct(
        string $name,
        string $price,
        int $inventory,
        ProductStatus $status = ProductStatus::Active,
    ): Product {
        return Product::query()->create([
            'name' => $name,
            'price' => $price,
            'inventory_quantity' => $inventory,
            'reserved_quantity' => 0,
            'status' => $status,
        ]);
    }

    private function authenticateUser(string $email = 'shopper@example.com'): string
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
