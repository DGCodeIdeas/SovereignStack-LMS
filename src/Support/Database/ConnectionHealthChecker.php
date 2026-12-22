<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Support\Database;

use Doctrine\DBAL\Connection;

final readonly class ConnectionHealthChecker
{
    public function __construct(
        private Connection $connection,
    ) {}

    public function isHealthy(): bool
    {
        try {
            $this->connection->executeQuery('SELECT 1');
        } catch (\Throwable) {
            return false;
        }

        return true;
    }
}
