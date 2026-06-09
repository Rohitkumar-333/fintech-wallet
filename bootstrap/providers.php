<?php

use App\Providers\AppServiceProvider;
use App\Providers\AuthServiceProvider;
use App\Providers\QueueServiceProvider;
use App\Providers\RepositoryServiceProvider;

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\AuthServiceProvider::class,
    App\Providers\RepositoryServiceProvider::class,
    App\Providers\QueueServiceProvider::class,
    App\Modules\Logging\Providers\LoggingServiceProvider::class,
];
