<?php

namespace App\Modules\Withdrawals\Http\Controllers;

use App\Models\User;
use App\Modules\Withdrawals\Http\Requests\CreateWithdrawalRequest;
use App\Modules\Withdrawals\Http\Resources\WithdrawalResource;
use App\Modules\Withdrawals\Services\WithdrawalService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class WithdrawalController extends Controller
{
    public function __construct(
        private readonly WithdrawalService $withdrawalService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user('api');

        $withdrawals = $this->withdrawalService->listWithdrawals($user, (int) $request->input('per_page', 15));

        return ApiResponse::success([
            'items' => WithdrawalResource::collection($withdrawals->items()),
            'pagination' => [
                'current_page' => $withdrawals->currentPage(),
                'per_page' => $withdrawals->perPage(),
                'total' => $withdrawals->total(),
                'last_page' => $withdrawals->lastPage(),
            ],
        ]);
    }

    public function show(Request $request, int $withdrawal): JsonResponse
    {
        $user = $request->user('api');

        $model = $this->withdrawalService->getWithdrawal($user, $withdrawal);

        return ApiResponse::success(new WithdrawalResource($model));
    }

    public function store(CreateWithdrawalRequest $request): JsonResponse
    {
        $user = $request->user('api');

        $amount = number_format((float) $request->input('amount'), 4, '.', '');

        $withdrawal = $this->withdrawalService->requestWithdrawal(
            user: $user,
            amount: $amount,
            payoutDetails: $request->input('payout_details'),
            idempotencyKey: (string) $request->attributes->get('idempotency_key'),
        );

        return ApiResponse::success(
            new WithdrawalResource($withdrawal),
            'Withdrawal request submitted successfully.',
            201,
        );
    }
}
