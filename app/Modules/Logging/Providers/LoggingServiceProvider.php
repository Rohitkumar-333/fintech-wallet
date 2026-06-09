<?php

namespace App\Modules\Logging\Providers;

use App\Modules\Logging\Listeners\QueueMonitoringListener;
use App\Modules\Logging\Repositories\Contracts\ApiLogRepositoryInterface;
use App\Modules\Logging\Repositories\Eloquent\ApiLogRepository;
use App\Modules\Logging\Services\ApiLogService;
use App\Modules\Logging\Services\ErrorLogService;
use App\Modules\Logging\Services\StructuredLogger;
use App\Modules\Logging\Support\CorrelationContext;
use App\Modules\Logging\Support\SensitiveDataRedactor;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Throwable;

class LoggingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CorrelationContext::class);
        $this->app->singleton(SensitiveDataRedactor::class);
        $this->app->singleton(StructuredLogger::class);
        $this->app->singleton(ApiLogService::class);
        $this->app->singleton(ErrorLogService::class);

        $this->app->bind(ApiLogRepositoryInterface::class, ApiLogRepository::class);
    }

    public function boot(): void
    {
        $this->registerExceptionReporting();
        $this->registerQueueMonitoring();
    }

    private function registerExceptionReporting(): void
    {
        if ($this->app->runningUnitTests() && ! config('monitoring.errors.log_in_tests', false)) {
            return;
        }

        $this->callAfterResolving(ExceptionHandler::class, function (ExceptionHandler $handler): void {
            $handler->reportable(function (Throwable $exception): void {
                $this->app->make(ErrorLogService::class)->report($exception);
            });
        });
    }

    private function registerQueueMonitoring(): void
    {
        $listener = QueueMonitoringListener::class;

        Event::listen(JobQueued::class, [$listener, 'handleJobQueued']);
        Event::listen(JobProcessing::class, [$listener, 'handleJobProcessing']);
        Event::listen(JobProcessed::class, [$listener, 'handleJobProcessed']);
        Event::listen(JobFailed::class, [$listener, 'handleJobFailed']);
    }
}
