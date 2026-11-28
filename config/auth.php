<?php

return [
    'providers' => [
        'users' => [
            // database, eloquent
            'driver' => 'eloquent',
            'model' => App\Models\User::class,
        ],
    ],
];
