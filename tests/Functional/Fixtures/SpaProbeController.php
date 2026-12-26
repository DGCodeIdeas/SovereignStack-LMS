<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Functional\Fixtures;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

final class SpaProbeController
{
    public function __invoke(Request $request): JsonResponse
    {
        return new JsonResponse([
            'ok' => true,
            'method' => $request->getMethod(),
        ]);
    }
}
