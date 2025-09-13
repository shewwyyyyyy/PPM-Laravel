<?php

return [
    // Include both API and non-api prefixed routes used by the Ionic app
    // You added web.php endpoints like /buildings, /rescue-requests etc.
    'paths' => ['api/*', 'users/*', 'buildings*', 'floors*', 'rooms*', 'conversations/*', 'audio/*', 'openai/*', 'rescue-requests*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => [
        'http://localhost:8100',
        'http://127.0.0.1:8100',
        'http://localhost:5173',
        'http://127.0.0.1:5173'
    ],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    // If you need Sanctum/session cookies from Ionic set this to true
    'supports_credentials' => true,
];
