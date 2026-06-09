<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Admin\Http\Requests\AdminPaginationRequest;
use App\Modules\Admin\Http\Requests\RejectWithdrawalRequest;
use App\Modules\Admin\Http\Resources\AdminWithdrawalResource;
use App\Modules\Admin\Services\AdminWithdrawalService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class AdminWithdrawalController extends Controller
{
    public function __construct(
        private readonly AdminWithdrawalService $adminWithdrawalService,
    ) {}

    public function pending(AdminPaginationRequest $request): JsonResponse
    {
        $paginator = $this->adminWithdrawalService->listPending($request->perPage());

        return ApiResponse::success($this->paginatedWithdrawals($paginator));
    }

    public function approve(int $id): JsonResponse
    {
        $withdrawal = $this->adminWithdrawalService->approve($id);

        return ApiResponse::success(new AdminWithdrawalResource($withdrawal));
    }

    public function reject(RejectWithdrawalRequest $request, int $id): JsonResponse
    {
        $withdrawal = $this->adminWithdrawalService->reject($id, $request->input('reason'));

        return ApiResponse::success(new AdminWithdrawalResource($withdrawal));
    }

    private function paginatedWithdrawals(LengthAwarePaginator $paginator): array
    {
        return [
            'items' => AdminWithdrawalResource::collection($paginator->items()),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ];
    }
}
