<?php

return [

    'default_currency' => env('WALLET_DEFAULT_CURRENCY', 'USD'),

    'money_scale' => 4,

    'limits' => [
        'max_topup_amount' => env('WALLET_MAX_TOPUP_AMOUNT', '100000.0000'),
        'withdrawal_min_amount' => env('WITHDRAWAL_MIN_AMOUNT', '10.0000'),
        'withdrawal_daily_limit' => env('WITHDRAWAL_DAILY_LIMIT', '50000.0000'),
    ],

    'queues' => [
        'critical' => 'critical',
        'default' => 'default',
        'low' => 'low',
    ],

    'job' => [
        'max_tries' => 3,
        'backoff' => [10, 60, 300],
        'timeout' => 120,
    ],

    'withdrawal' => [
        'processing_queue' => env('WITHDRAWAL_QUEUE', 'critical'),
        'job_lock_ttl' => (int) env('WITHDRAWAL_JOB_LOCK_TTL', 120),
        'unique_for' => (int) env('WITHDRAWAL_JOB_UNIQUE_FOR', 3600),
        'stuck_processing_minutes' => (int) env('WITHDRAWAL_STUCK_MINUTES', 30),
    ],

    'redis' => [
        'databases' => [
            'default' => (int) env('REDIS_DB', 0),
            'cache' => (int) env('REDIS_CACHE_DB', 1),
            'queue' => (int) env('REDIS_QUEUE_DB', 2),
        ],
        'keys' => [
            'wallet_lock' => 'lock:wallet:%d',
            'order_lock' => 'lock:order:%d',
            'product_lock' => 'lock:product:%d',
            'withdrawal_job_lock' => 'lock:withdrawal:%d',
            'wallet_balance_cache' => 'wallet:balance:%d',
            'product_stock_cache' => 'product:stock:%d',
            'idempotency_cache' => 'idempotency:%d:%s:%s',
            'jwt_blacklist' => 'jwt:blacklist:%s',
        ],
        'ttl' => [
            'wallet_balance_cache' => 300,
            'product_stock_cache' => 60,
            'idempotency_cache' => 3600,
        ],
    ],

    'transaction' => [
        'lock_order' => ['product', 'wallet'],
        'deadlock_retries' => 3,
    ],

];
