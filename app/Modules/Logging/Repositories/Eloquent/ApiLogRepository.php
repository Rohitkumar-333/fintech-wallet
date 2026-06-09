<?php

namespace App\Modules\Logging\Repositories\Eloquent;

use App\Modules\Logging\Models\ApiLog;
use App\Modules\Logging\Repositories\Contracts\ApiLogRepositoryInterface;

class ApiLogRepository implements ApiLogRepositoryInterface
{
    public function create(array $attributes): ApiLog
    {
        return ApiLog::query()->create($attributes);
    }
}
