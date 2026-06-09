<?php

namespace App\Modules\Orders\Repositories\Contracts;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OrderRepositoryInterface
{
    public function create(array $attributes): Order;

    public function findById(int $id): ?Order;

    public function findByIdForUser(int $id, User $user): ?Order;

    public function markPaid(Order $order, string $transactionUuid): Order;

    public function paginateByUser(User $user, int $perPage = 15): LengthAwarePaginator;

    public function createItem(array $attributes): \App\Modules\Orders\Models\OrderItem;
}
