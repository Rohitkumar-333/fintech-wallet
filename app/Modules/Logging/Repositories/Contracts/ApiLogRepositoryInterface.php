<?php

namespace App\Modules\Logging\Repositories\Contracts;

use App\Modules\Logging\Models\ApiLog;

interface ApiLogRepositoryInterface
{
    public function create(array $attributes): ApiLog;
}
