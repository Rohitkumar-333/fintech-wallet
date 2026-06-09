<?php

namespace App\Modules\Orders\Repositories\Eloquent;

use App\Models\User;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrderRepository implements OrderRepositoryInterface
{
    public function create(array $attributes): Order
    {
        return Order::query()->create($attributes);
    }

    public function findById(int $id): ?Order
    {
        return Order::query()->with(['items.product'])->find($id);
    }

    public function findByIdForUser(int $id, User $user): ?Order
    {
        return Order::query()
            ->with(['items.product'])
            ->where('user_id', $user->id)
            ->find($id);
    }

    public function markPaid(Order $order, string $transactionUuid): Order
    {
        $order->status = OrderStatus::Paid;
        $order->transaction_uuid = $transactionUuid;
        $order->save();

        return $order->fresh(['items.product']);
    }

    public function paginateByUser(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return Order::query()
            ->with(['items'])
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function createItem(array $attributes): OrderItem
    {
        return OrderItem::query()->create($attributes);
    }
}
