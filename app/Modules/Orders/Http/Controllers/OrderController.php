<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Models\User;
use App\Modules\Orders\Http\Requests\CreateOrderRequest;
use App\Modules\Orders\Http\Resources\OrderResource;
use App\Modules\Orders\Services\OrderService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user('api');

        $orders = $this->orderService->listOrders($user, (int) $request->input('per_page', 15));

        return ApiResponse::success([
            'items' => OrderResource::collection($orders->items()),
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'last_page' => $orders->lastPage(),
            ],
        ]);
    }

    public function show(Request $request, int $order): JsonResponse
    {
        $user = $request->user('api');

        $orderModel = $this->orderService->getOrder($user, $order);

        return ApiResponse::success(new OrderResource($orderModel));
    }

    public function store(CreateOrderRequest $request): JsonResponse
    {
        $user = $request->user('api');

        $order = $this->orderService->createOrder(
            user: $user,
            items: $request->input('items'),
            idempotencyKey: (string) $request->attributes->get('idempotency_key'),
        );

        return ApiResponse::success(
            new OrderResource($order),
            'Order created successfully.',
            201,
        );
    }
}
