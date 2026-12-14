<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | The employee web app is served from the same host as the API (`/app/`),
    | so it needs no CORS exception. Native builds send no Origin header.
    | The entries below only allow browser clients from the production domain
    | and local development hosts.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_filter(explode(',', env(
        'CORS_ALLOWED_ORIGINS',
        'https://attendance.maggadit-projects.com,http://localhost:12000,http://127.0.0.1:12000',
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 3600,

    'supports_credentials' => false,

];
