<?php

namespace App\Modules\Ledger\Http\Controllers\Admin;

use App\Modules\Ledger\DTOs\LedgerAuditFilterDTO;
use App\Modules\Ledger\Enums\LedgerStatus;
use App\Modules\Ledger\Enums\LedgerTransactionType;
use App\Modules\Ledger\Http\Requests\LedgerAuditRequest;
use App\Modules\Ledger\Http\Resources\LedgerAuditSummaryResource;
use App\Modules\Ledger\Http\Resources\LedgerTraceResource;
use App\Modules\Ledger\Services\LedgerAuditService;
use App\Modules\Wallet\Http\Resources\WalletLedgerResource;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class LedgerAuditController extends Controller
{
    public function __construct(
        private readonly LedgerAuditService $ledgerAuditService,
    ) {}

    public function index(LedgerAuditRequest $request): JsonResponse
    {
        $filters = new LedgerAuditFilterDTO(
            walletId: $request->integer('wallet_id') ?: null,
            transactionUuid: $request->input('transaction_uuid'),
            transactionType: $request->enum('transaction_type', LedgerTransactionType::class),
            status: $request->enum('status', LedgerStatus::class),
            referenceType: $request->input('reference_type'),
            referenceId: $request->integer('reference_id') ?: null,
            fromDate: $request->input('from_date'),
            toDate: $request->input('to_date'),
            perPage: (int) $request->input('per_page', 15),
        );

        $audit = $this->ledgerAuditService->audit($filters);

        return ApiResponse::success([
            'items' => WalletLedgerResource::collection($audit->items()),
            'pagination' => [
                'current_page' => $audit->currentPage(),
                'per_page' => $audit->perPage(),
                'total' => $audit->total(),
                'last_page' => $audit->lastPage(),
            ],
        ]);
    }

    public function traceTransaction(string $transactionUuid): JsonResponse
    {
        $trace = $this->ledgerAuditService->traceTransactionForAdmin($transactionUuid);

        return ApiResponse::success(new LedgerTraceResource($trace));
    }

    public function traceReference(string $referenceType, int $referenceId): JsonResponse
    {
        $trace = $this->ledgerAuditService->traceReferenceForAdmin($referenceType, $referenceId);

        return ApiResponse::success(new LedgerTraceResource($trace));
    }

    public function summarize(int $wallet): JsonResponse
    {
        $summary = $this->ledgerAuditService->summarizeWalletForAdmin($wallet);

        return ApiResponse::success(new LedgerAuditSummaryResource($summary));
    }
}
