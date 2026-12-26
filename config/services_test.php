<?php

declare(strict_types=1);

return [
    'services' => [
        '_defaults' => [
            'autowire' => true,
            'autoconfigure' => true,
        ],
        'SovereignStack\Lms\Tests\Functional\Fixtures\ProblemProbeController' => [
            'tags' => [
                'controller.service_arguments',
            ],
        ],
        'SovereignStack\Lms\Tests\Functional\Fixtures\SpaProbeController' => [
            'tags' => [
                'controller.service_arguments',
            ],
        ],
        'SovereignStack\Lms\Tests\Functional\Fixtures\DeterministicTokenGenerator' => [
            'public' => true,
        ],
        'SovereignStack\Lms\Support\Identifier\TokenGeneratorInterface' => [
            'alias' => 'SovereignStack\Lms\Tests\Functional\Fixtures\DeterministicTokenGenerator',
            'public' => true,
        ],
        'SovereignStack\Lms\Service\Enrollment\EnrollmentService' => [
            'public' => true,
        ],
        'SovereignStack\Lms\Service\Learning\LearningService' => [
            'public' => true,
        ],
    ],
];
