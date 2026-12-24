<?php

declare(strict_types=1);

return [
    'framework' => [
        'mailer' => [
            'dsn' => '%env(MAILER_DSN)%',
        ],
    ],
];
