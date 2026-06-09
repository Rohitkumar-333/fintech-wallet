<?php

namespace App\Modules\Logging\Support;

use Illuminate\Log\Logger;
use Monolog\Formatter\JsonFormatter;

class StructuredLogTap
{
    public function __invoke(Logger $logger): void
    {
        foreach ($logger->getHandlers() as $handler) {
            $handler->setFormatter(new JsonFormatter);
        }
    }
}
