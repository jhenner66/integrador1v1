<?php

$allowedOriginsEnv = trim((string) env('CORS_ALLOWED_ORIGINS', ''));
$allowedOrigins = $allowedOriginsEnv !== ''
    ? array_values(array_filter(array_map('trim', explode(',', $allowedOriginsEnv))))
    : [];

$allowedOriginPatterns = $allowedOrigins === []
    ? [
        '#^https://[a-z0-9-]+\.vercel\.app$#i',
        '#^http://localhost(:\d+)?$#i',
        '#^http://127\.0\.0\.1(:\d+)?$#i',
    ]
    : [];

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => $allowedOrigins,

    'allowed_origins_patterns' => $allowedOriginPatterns,

    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type', 'X-Requested-With', 'Origin'],

    'exposed_headers' => ['Content-Disposition', 'X-XSS-Neutralized', 'X-Security-Notice'],

    'max_age' => 86400,

    'supports_credentials' => false,

];
