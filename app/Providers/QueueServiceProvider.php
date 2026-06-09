<?php

namespace App\Providers;

use App\Modules\Withdrawals\Console\RecoverStuckWithdrawalsCommand;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\ServiceProvider;

class QueueServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                RecoverStuckWithdrawalsCommand::class,
            ]);
        }

        Schedule::command('withdrawals:recover-stuck')->everyFiveMinutes();
    }
}
