<?php

declare(strict_types=1);

return [
    'problem_probe' => [
        'path' => '/_test/problem/{type}',
        'controller' => 'SovereignStack\Lms\Tests\Functional\Fixtures\ProblemProbeController',
        'methods' => ['GET'],
    ],
];
