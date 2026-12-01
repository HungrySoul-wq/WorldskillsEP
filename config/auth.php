<?php

return [

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'organizer'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'organizers'),
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
        'organizer' => [
            'driver' => 'session',
            'provider' => 'organizers',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', App\Models\User::class),
        ],
        'organizers' => [
            'driver' => 'eloquent',
            'model' => App\Models\Organizer::class,
        ],
    ],

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
        'organizers' => [
            'provider' => 'organizers',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];