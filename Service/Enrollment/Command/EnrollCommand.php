<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Enrollment\Command;

final readonly class EnrollCommand
{
    public function __construct(
        public string $actorUserId,
        public string $learnerUserId,
        public string $courseId,
    ) {}
}
