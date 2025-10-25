<?php

return [
    'default' => env('APP_ENV', 'production'),

    'environments' => [
        'production' => [
            'driver' => 'file',
            'store' => 'database',
        ],
    ],
];


