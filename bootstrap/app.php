<?php

use App\Modules\Logging\Http\Middleware\AssignCorrelationId;
use App\Modules\Logging\Http\Middleware\LogApiRequest;
use App\Modules\Admin\Exceptions\AdminWithdrawalException;
use App\Modules\Auth\Exceptions\AccountSuspendedException;
use App\Modules\Idempotency\Exceptions\IdempotencyConflictException;
use App\Modules\Ledger\Exceptions\InsufficientFundsException;
use App\Modules\Ledger\Exceptions\LedgerAccessDeniedException;
use App\Modules\Ledger\Exceptions\LedgerNotFoundException;
use App\Modules\Orders\Exceptions\OrderAccessDeniedException;
use App\Modules\Products\Exceptions\InsufficientInventoryException;
use App\Modules\Products\Exceptions\ProductUnavailableException;
use App\Modules\Wallet\Exceptions\WalletAccessDeniedException;
use App\Modules\Wallet\Exceptions\WalletFrozenException;
use App\Modules\Withdrawals\Exceptions\WithdrawalAccessDeniedException;
use App\Modules\Withdrawals\Exceptions\WithdrawalLimitExceededException;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenBlacklistedException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [
            AssignCorrelationId::class,
        ]);

        $middleware->api(append: [
            LogApiRequest::class,
        ]);

        $middleware->alias([
            'jwt.auth' => \Tymon\JWTAuth\Http\Middleware\Authenticate::class,
            'jwt.refresh' => \Tymon\JWTAuth\Http\Middleware\RefreshToken::class,
            'auth.active' => \App\Modules\Auth\Http\Middleware\EnsureUserIsActive::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'idempotency' => \App\Modules\Idempotency\Http\Middleware\EnsureIdempotency::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error($e->getMessage() ?: 'Unauthenticated.', 401);
            }
        });

        $exceptions->render(function (UnauthorizedException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error('You do not have permission to perform this action.', 403);
            }
        });

        $exceptions->render(function (IdempotencyConflictException $e, Request $request) {
            if ($request->is('api/*')) {
                $status = str_contains($e->getMessage(), 'required') ? 400 : 409;

                return ApiResponse::error($e->getMessage(), $status);
            }
        });

        $exceptions->render(function (WalletAccessDeniedException|WalletFrozenException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error($e->getMessage(), 403);
            }
        });

        $exceptions->render(function (InsufficientFundsException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error($e->getMessage(), 422);
            }
        });

        $exceptions->render(function (LedgerNotFoundException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error($e->getMessage(), 404);
            }
        });

        $exceptions->render(function (LedgerAccessDeniedException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error($e->getMessage(), 403);
            }
        });

        $exceptions->render(function (OrderAccessDeniedException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error($e->getMessage(), 403);
            }
        });

        $exceptions->render(function (InsufficientInventoryException|ProductUnavailableException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error($e->getMessage(), 422);
            }
        });

        $exceptions->render(function (WithdrawalAccessDeniedException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error($e->getMessage(), 403);
            }
        });

        $exceptions->render(function (WithdrawalLimitExceededException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error($e->getMessage(), 422);
            }
        });

        $exceptions->render(function (AdminWithdrawalException $e, Request $request) {
            if ($request->is('api/*')) {
                $status = match (true) {
                    str_contains($e->getMessage(), 'not found') => 404,
                    str_contains($e->getMessage(), 'already being processed') => 409,
                    default => 422,
                };

                return ApiResponse::error($e->getMessage(), $status);
            }
        });

        $exceptions->render(function (AccountSuspendedException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error($e->getMessage(), 403);
            }
        });

        $exceptions->render(function (TokenExpiredException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error('Token has expired.', 401);
            }
        });

        $exceptions->render(function (TokenInvalidException|TokenBlacklistedException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error('Token is invalid.', 401);
            }
        });

        $exceptions->render(function (JWTException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error('Could not process token.', 401);
            }
        });
    })->create();
