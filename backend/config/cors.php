<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Strict CORS security policy for decoupled Next.js web frontend and mobile APIs.
    | Wildcard origins ('*') are strictly prohibited when supports_credentials is true.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie', 'health/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_filter(explode(',', env('CORS_ALLOWED_ORIGINS', 'https://portal.lumoracluster.com,https://app.lumoracluster.com,http://localhost:3000'))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'X-Requested-With', 'Authorization', 'X-CSRF-TOKEN', 'X-Request-ID', 'CF-Ray', 'X-School-ID', 'Idempotency-Key', 'X-Idempotency-Key'],

    'exposed_headers' => ['X-Request-ID', 'X-RateLimit-Limit', 'X-RateLimit-Remaining'],

    'max_age' => 86400,

    'supports_credentials' => true,

];
