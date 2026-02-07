<?php

return [
    /*
    |--------------------------------------------------------------------------
    | License Server Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for connecting to the license verification server
    |
    */

    'server_url' => env('LICENSE_SERVER_URL', 'http://localhost:8000/api/license/verify'),
    
    'app_secret' => env('LICENSE_APP_SECRET', ''),
    
    'timeout' => env('LICENSE_TIMEOUT', 30),
    
    'retry_attempts' => env('LICENSE_RETRY_ATTEMPTS', 3),
    
    'cache_ttl' => env('LICENSE_CACHE_TTL', 3600), // 1 hour
];
