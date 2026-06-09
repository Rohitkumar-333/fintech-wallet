<?php

return [

    'ttl_hours' => (int) env('IDEMPOTENCY_TTL_HOURS', 24),

    'lock_seconds' => (int) env('IDEMPOTENCY_LOCK_SECONDS', 30),

    'header' => 'Idempotency-Key',

    'required_routes' => [
        'api/v1/wallets/topup',
        'api/v1/orders',
        'api/v1/withdrawals',
    ],

    'store' => [
        'driver' => 'database',
        'cache_driver' => 'redis',
    ],

];
