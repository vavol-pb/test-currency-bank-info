<?php

return [
    'secret' => env('JWT_SECRET', env('APP_KEY')),
    'ttl' => (int) env('JWT_TTL', 15),
    'refresh_ttl' => (int) env('JWT_REFRESH_TTL', 10080),
    'algo' => env('JWT_ALGO', 'HS256'),
    'access_cookie' => env('JWT_ACCESS_COOKIE', 'access_token'),
    'refresh_cookie' => env('JWT_REFRESH_COOKIE', 'refresh_token'),
    'cookie_secure' => (bool) env('JWT_COOKIE_SECURE', false),
    'cookie_same_site' => env('JWT_COOKIE_SAME_SITE', 'lax'),
];
