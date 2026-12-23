<?php

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => array_values(array_unique(array_filter([
        env('FRONTEND_URL'),
        ...(
            env('APP_ENV', 'production') === 'local'
                ? [
                    'http://localhost:5500',
                    'http://127.0.0.1:5500',
                    'http://localhost:5173',
                ]
                : []
        ),
    ]))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
