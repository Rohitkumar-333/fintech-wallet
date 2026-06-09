<?php

namespace App\Modules\Wallet\Http\Controllers;

use App\Models\User;
use App\Modules\Wallet\Http\Requests\TopupRequest;
use App\Modules\Wallet\Http\Requests\WalletHistoryRequest;
use App\Modules\Wallet\Http\Resources\TopupResultResource;
use App\Modules\Wallet\Http\Resources\WalletBalanceResource;
use App\Modules\Wallet\Http\Resources\WalletLedgerResource;
use App\Modules\Wallet\Http\Resources\WalletResource;
use App\Modules\Wallet\Services\WalletService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class WalletController extends Controller
{
    public function __construct(
        private readonly WalletService $walletService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user('api');

        $wallet = $this->walletService->getOrCreateWallet($user);

        return ApiResponse::success(new WalletResource($wallet));
    }

    public function balance(Request $request, ?int $wallet = null): JsonResponse
    {
        $user = $request->user('api');

        $balance = $this->walletService->getBalance($user, $wallet);

        return ApiResponse::success(new WalletBalanceResource($balance));
    }

    public function history(WalletHistoryRequest $request, ?int $wallet = null): JsonResponse
    {
        $user = $request->user('api');

        $history = $this->walletService->getHistory(
            $user,
            $wallet,
            (int) $request->input('per_page', 15),
        );

        return ApiResponse::success([
            'items' => WalletLedgerResource::collection($history->items()),
            'pagination' => [
                'current_page' => $history->currentPage(),
                'per_page' => $history->perPage(),
                'total' => $history->total(),
                'last_page' => $history->lastPage(),
            ],
        ]);
    }

    public function topup(TopupRequest $request): JsonResponse
    {
        $user = $request->user('api');

        $amount = number_format((float) $request->input('amount'), 4, '.', '');

        $result = $this->walletService->topup(
            user: $user,
            amount: $amount,
            metadata: [
                'idempotency_key' => (string) $request->attributes->get('idempotency_key'),
            ],
        );

        return ApiResponse::success(
            new TopupResultResource($result),
            'Wallet topped up successfully.',
            201,
        );
    }
}
