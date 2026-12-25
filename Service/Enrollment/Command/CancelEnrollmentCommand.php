<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Enrollment\Command;

final readonly class CancelEnrollmentCommand
{
    public function __construct(
        public string $actorUserId,
        public string $enrollmentId,
    ) {}
}
