<?php

namespace App\Providers;

use App\Modules\Auth\Services\AuthService;
use App\Modules\Auth\Services\DeviceTrackingService;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DeviceTrackingService::class);
        $this->app->singleton(AuthService::class);
    }
}
