<?php

declare(strict_types=1);

return [
    'framework' => [
        'secret' => '%env(APP_SECRET)%',
        'http_method_override' => false,
        'handle_all_throwables' => true,
        'csrf_protection' => null,
        'session' => [
            'cookie_httponly' => true,
            'cookie_samesite' => 'lax',
            'cookie_secure' => 'auto',
            'gc_maxlifetime' => 1800,
        ],
    ],
    'when@test' => [
        'framework' => [
            'test' => true,
        ],
    ],
];
