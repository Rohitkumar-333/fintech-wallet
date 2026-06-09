<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Admin\Http\Requests\AdminPaginationRequest;
use App\Modules\Admin\Http\Resources\AdminFailedTransactionResource;
use App\Modules\Admin\Http\Resources\AdminWithdrawalResource;
use App\Modules\Admin\Http\Resources\TopUserVolumeResource;
use App\Modules\Admin\Http\Resources\WalletBalanceReportResource;
use App\Modules\Admin\Services\AdminReportService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Routing\Controller;

class AdminReportController extends Controller
{
    public function __construct(
        private readonly AdminReportService $adminReportService,
    ) {}

    public function walletBalance(): JsonResponse
    {
        return ApiResponse::success(
            new WalletBalanceReportResource($this->adminReportService->walletBalance()),
        );
    }

    public function failedTransactions(AdminPaginationRequest $request): JsonResponse
    {
        return ApiResponse::success(
            $this->paginated(
                $this->adminReportService->failedTransactions($request->perPage()),
                AdminFailedTransactionResource::class,
            ),
        );
    }

    public function processedWithdrawals(AdminPaginationRequest $request): JsonResponse
    {
        return ApiResponse::success(
            $this->paginated(
                $this->adminReportService->processedWithdrawals($request->perPage()),
                AdminWithdrawalResource::class,
            ),
        );
    }

    public function topUsersVolume(AdminPaginationRequest $request): JsonResponse
    {
        return ApiResponse::success(
            $this->paginated(
                $this->adminReportService->topUsersVolume($request->perPage()),
                TopUserVolumeResource::class,
            ),
        );
    }

    private function paginated(LengthAwarePaginator $paginator, string $resourceClass): array
    {
        return [
            'items' => $resourceClass::collection($paginator->items()),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ];
    }
}
