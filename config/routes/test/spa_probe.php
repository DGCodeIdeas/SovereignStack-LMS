<?php

declare(strict_types=1);

return [
    'spa_probe' => [
        'path' => '/spa-api/v1/probe',
        'controller' => 'SovereignStack\Lms\Tests\Functional\Fixtures\SpaProbeController',
        'methods' => ['GET', 'POST'],
    ],
];
