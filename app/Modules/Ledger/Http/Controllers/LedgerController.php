<?php

namespace App\Modules\Ledger\Http\Controllers;

use App\Models\User;
use App\Modules\Ledger\Http\Resources\LedgerAuditSummaryResource;
use App\Modules\Ledger\Http\Resources\LedgerTraceResource;
use App\Modules\Ledger\Services\LedgerAuditService;
use App\Modules\Wallet\Services\WalletService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class LedgerController extends Controller
{
    public function __construct(
        private readonly LedgerAuditService $ledgerAuditService,
        private readonly WalletService $walletService,
    ) {}

    public function traceTransaction(Request $request, string $transactionUuid): JsonResponse
    {
        $user = $request->user('api');

        $trace = $this->ledgerAuditService->traceTransaction($user, $transactionUuid);

        return ApiResponse::success(new LedgerTraceResource($trace));
    }

    public function traceReference(Request $request, string $referenceType, int $referenceId): JsonResponse
    {
        $user = $request->user('api');

        $trace = $this->ledgerAuditService->traceReference($user, $referenceType, $referenceId);

        return ApiResponse::success(new LedgerTraceResource($trace));
    }

    public function summarize(Request $request, ?int $wallet = null): JsonResponse
    {
        $user = $request->user('api');

        $balance = $this->walletService->getBalance($user, $wallet);
        $summary = $this->ledgerAuditService->summarizeWallet($user, $balance->walletId);

        return ApiResponse::success(new LedgerAuditSummaryResource($summary));
    }
}
