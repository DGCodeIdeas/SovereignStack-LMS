<?php

declare(strict_types=1);

return [
    'shared_controllers' => [
        'resource' => [
            'path' => '../Controller/Shared/',
            'namespace' => 'SovereignStack\Lms\Controller\Shared',
        ],
        'type' => 'attribute',
    ],
    'identity_controllers' => [
        'resource' => [
            'path' => '../Controller/Identity/',
            'namespace' => 'SovereignStack\Lms\Controller\Identity',
        ],
        'type' => 'attribute',
    ],
    'admin_controllers' => [
        'resource' => [
            'path' => '../Controller/Admin/',
            'namespace' => 'SovereignStack\Lms\Controller\Admin',
        ],
        'type' => 'attribute',
    ],
    'organisation_controllers' => [
        'resource' => [
            'path' => '../Controller/Organisation/',
            'namespace' => 'SovereignStack\Lms\Controller\Organisation',
        ],
        'type' => 'attribute',
    ],
    'course_controllers' => [
        'resource' => [
            'path' => '../Controller/Course/',
            'namespace' => 'SovereignStack\Lms\Controller\Course',
        ],
        'type' => 'attribute',
    ],
    'learning_controllers' => [
        'resource' => [
            'path' => '../Controller/Learning/',
            'namespace' => 'SovereignStack\Lms\Controller\Learning',
        ],
        'type' => 'attribute',
    ],
    'enrollment_controllers' => [
        'resource' => [
            'path' => '../Controller/Enrollment/',
            'namespace' => 'SovereignStack\Lms\Controller\Enrollment',
        ],
        'type' => 'attribute',
    ],
];
