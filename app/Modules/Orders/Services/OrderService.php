<?php

namespace App\Modules\Orders\Services;

use App\Models\User;
use App\Modules\Ledger\DTOs\LedgerMovementDTO;
use App\Modules\Ledger\Enums\LedgerTransactionType;
use App\Modules\Ledger\Services\LedgerService;
use App\Modules\Orders\DTOs\OrderLineDTO;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Exceptions\OrderAccessDeniedException;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Repositories\Contracts\OrderRepositoryInterface;
use App\Modules\Products\Exceptions\ProductUnavailableException;
use App\Modules\Products\Repositories\Contracts\ProductRepositoryInterface;
use App\Modules\Wallet\Services\WalletService;
use App\Shared\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly WalletService $walletService,
        private readonly LedgerService $ledgerService,
    ) {}

    public function createOrder(User $user, array $items, string $idempotencyKey): Order
    {
        $aggregatedItems = $this->aggregateItems($items);
        $transactionUuid = (string) Str::uuid();

        return DB::transaction(function () use ($user, $aggregatedItems, $idempotencyKey, $transactionUuid) {
            $wallet = $this->walletService->getOrCreateWallet($user);

            $productIds = array_keys($aggregatedItems);
            $lockedProducts = $this->productRepository->lockManyForUpdate($productIds);

            $orderLines = [];
            $totalAmount = '0.0000';

            foreach ($aggregatedItems as $productId => $quantity) {
                $product = $lockedProducts->get($productId);

                if ($product === null || ! $product->isActive()) {
                    throw ProductUnavailableException::forProduct((int) $productId);
                }

                $unitPrice = Money::format((string) $product->price);
                $lineTotal = Money::multiply($unitPrice, $quantity);

                $orderLines[] = new OrderLineDTO(
                    productId: (int) $productId,
                    quantity: $quantity,
                    unitPrice: $unitPrice,
                    lineTotal: $lineTotal,
                );

                $totalAmount = Money::add($totalAmount, $lineTotal);
            }

            if (! Money::isPositive($totalAmount)) {
                throw new \InvalidArgumentException('Order total must be greater than zero.');
            }

            $order = $this->orderRepository->create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user->id,
                'total_amount' => $totalAmount,
                'status' => OrderStatus::Pending,
                'idempotency_key' => $idempotencyKey,
            ]);

            foreach ($orderLines as $line) {
                $this->orderRepository->createItem([
                    'order_id' => $order->id,
                    'product_id' => $line->productId,
                    'quantity' => $line->quantity,
                    'unit_price' => $line->unitPrice,
                    'line_total' => $line->lineTotal,
                ]);

                $product = $lockedProducts->get($line->productId);
                $this->productRepository->decrementInventory($product, $line->quantity);
            }

            $this->ledgerService->debit(new LedgerMovementDTO(
                walletId: $wallet->id,
                amount: $totalAmount,
                transactionType: LedgerTransactionType::OrderPayment,
                referenceType: 'order',
                referenceId: $order->id,
                metadata: [
                    'order_number' => $order->order_number,
                    'idempotency_key' => $idempotencyKey,
                ],
                transactionUuid: $transactionUuid,
            ));

            return $this->orderRepository->markPaid($order, $transactionUuid);
        });
    }

    public function getOrder(User $user, int $orderId): Order
    {
        $order = $this->orderRepository->findByIdForUser($orderId, $user);

        if ($order === null) {
            throw OrderAccessDeniedException::forUser($user->id, $orderId);
        }

        return $order;
    }

    public function listOrders(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return $this->orderRepository->paginateByUser($user, $perPage);
    }

    private function aggregateItems(array $items): array
    {
        $aggregated = [];

        foreach ($items as $item) {
            $productId = (int) $item['product_id'];
            $aggregated[$productId] = ($aggregated[$productId] ?? 0) + (int) $item['quantity'];
        }

        ksort($aggregated);

        return $aggregated;
    }

    private function generateOrderNumber(): string
    {
        return 'ORD-'.strtoupper(Str::random(12));
    }
}
