<?php

declare(strict_types=1);

return [
    'doctrine_migrations' => [
        'migrations_paths' => [
            'SovereignStack\Lms\Migrations' => '%kernel.project_dir%/migrations',
        ],
        'enable_profiler' => false,
    ],
];
