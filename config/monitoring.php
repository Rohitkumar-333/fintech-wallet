<?php

return [

    'correlation_header' => env('CORRELATION_ID_HEADER', 'X-Correlation-ID'),

    'api' => [
        'enabled' => env('API_LOG_ENABLED', true),
        'skip_paths' => [
            'up',
            'telescope',
            'telescope/*',
            'horizon',
            'horizon/*',
        ],
        'max_body_length' => (int) env('API_LOG_MAX_BODY_LENGTH', 8192),
        'log_successful' => env('API_LOG_SUCCESSFUL', true),
    ],

    'channels' => [
        'api' => env('LOG_API_CHANNEL', 'api'),
        'queue' => env('LOG_QUEUE_CHANNEL', 'queue'),
        'errors' => env('LOG_ERRORS_CHANNEL', 'errors'),
    ],

    'errors' => [
        'log_in_tests' => env('LOG_ERRORS_IN_TESTS', false),
    ],

];
