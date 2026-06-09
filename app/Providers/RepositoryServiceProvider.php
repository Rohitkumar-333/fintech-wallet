<?php

namespace App\Providers;

use App\Modules\Admin\Repositories\Contracts\AdminReportRepositoryInterface;
use App\Modules\Admin\Repositories\Eloquent\AdminReportRepository;
use App\Modules\Admin\Services\AdminReportService;
use App\Modules\Admin\Services\AdminWithdrawalService;
use App\Modules\Idempotency\Repositories\Contracts\IdempotencyKeyRepositoryInterface;
use App\Modules\Idempotency\Repositories\Eloquent\IdempotencyKeyRepository;
use App\Modules\Idempotency\Services\IdempotencyService;
use App\Modules\Ledger\Repositories\Contracts\WalletLedgerRepositoryInterface;
use App\Modules\Ledger\Repositories\Eloquent\WalletLedgerRepository;
use App\Modules\Ledger\Services\LedgerAuditService;
use App\Modules\Ledger\Services\LedgerService;
use App\Modules\Orders\Repositories\Contracts\OrderRepositoryInterface;
use App\Modules\Orders\Repositories\Eloquent\OrderRepository;
use App\Modules\Orders\Services\OrderService;
use App\Modules\Products\Repositories\Contracts\ProductRepositoryInterface;
use App\Modules\Products\Repositories\Eloquent\ProductRepository;
use App\Modules\Products\Services\ProductService;
use App\Modules\Wallet\Repositories\Contracts\WalletRepositoryInterface;
use App\Modules\Wallet\Repositories\Eloquent\WalletRepository;
use App\Modules\Wallet\Services\WalletService;
use App\Modules\Withdrawals\Contracts\PayoutProcessorInterface;
use App\Modules\Withdrawals\Repositories\Contracts\WithdrawalRepositoryInterface;
use App\Modules\Withdrawals\Repositories\Eloquent\WithdrawalRepository;
use App\Modules\Withdrawals\Services\SimulatedPayoutProcessor;
use App\Modules\Withdrawals\Services\WithdrawalProcessorService;
use App\Modules\Withdrawals\Services\WithdrawalService;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(WalletRepositoryInterface::class, WalletRepository::class);
        $this->app->bind(WalletLedgerRepositoryInterface::class, WalletLedgerRepository::class);
        $this->app->bind(IdempotencyKeyRepositoryInterface::class, IdempotencyKeyRepository::class);
        $this->app->bind(ProductRepositoryInterface::class, ProductRepository::class);
        $this->app->bind(OrderRepositoryInterface::class, OrderRepository::class);
        $this->app->bind(WithdrawalRepositoryInterface::class, WithdrawalRepository::class);
        $this->app->bind(AdminReportRepositoryInterface::class, AdminReportRepository::class);
        $this->app->bind(PayoutProcessorInterface::class, SimulatedPayoutProcessor::class);

        $this->app->singleton(LedgerService::class);
        $this->app->singleton(LedgerAuditService::class);
        $this->app->singleton(WalletService::class);
        $this->app->singleton(IdempotencyService::class);
        $this->app->singleton(ProductService::class);
        $this->app->singleton(OrderService::class);
        $this->app->singleton(WithdrawalService::class);
        $this->app->singleton(WithdrawalProcessorService::class);
        $this->app->singleton(AdminWithdrawalService::class);
        $this->app->singleton(AdminReportService::class);
    }
}
