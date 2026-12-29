<?php

$origins = array_values(array_filter(array_map(
    'trim',
    explode(',', (string) env('CORS_ALLOWED_ORIGINS', 'http://localhost:3000,http://localhost:5173'))
)));

return [
    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS)
    |--------------------------------------------------------------------------
    |
    | Client dan API dapat berada pada origin berbeda. Daftar origin diambil
    | dari env agar mudah disesuaikan per environment.
    |
    */

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $origins === ['*'] ? ['*'] : $origins,

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 86400,

    // Autentikasi memakai header Bearer, bukan cookie lintas origin.
    'supports_credentials' => (bool) env('CORS_SUPPORTS_CREDENTIALS', false),
];
