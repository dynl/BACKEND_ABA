<?php

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // FIX: Explicitly allow your known ports
    'allowed_origins' => [
        '*'
        // 'http://localhost:3000',      // Flutter Web
        // 'http://127.0.0.1:3000',      // Flutter Web (alternate)
        // 'http://localhost:5173',      // Vue Admin
        // 'http://127.0.0.1:5173',      // Vue Admin (alternate)
    ],
    //http://127.0.0.1:8000/api/login
    // Disable patterns to avoid conflicts
    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,

];
