<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Controller\Shared;

use Psr\Log\LoggerInterface;
use SovereignStack\Lms\Support\Database\ConnectionHealthChecker;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class HealthController
{
    #[Route('/health', name: 'app_health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return new JsonResponse([
            'status' => 'ok',
            'checks' => ['application' => 'ok'],
        ]);
    }

    #[Route('/ready', name: 'app_ready', methods: ['GET'])]
    public function ready(ConnectionHealthChecker $database, LoggerInterface $logger): JsonResponse
    {
        if (!$database->isHealthy()) {
            $logger->error('Readiness check failed: database is not reachable.');

            return new JsonResponse([
                'status' => 'not_ready',
                'checks' => ['database' => 'not_ready'],
            ], 503);
        }

        return new JsonResponse([
            'status' => 'ok',
            'checks' => ['application' => 'ok', 'database' => 'ok'],
        ]);
    }
}
