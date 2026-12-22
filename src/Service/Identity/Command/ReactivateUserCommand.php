<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Identity\Command;

final readonly class ReactivateUserCommand
{
    public function __construct(
        public string $actorUserId,
        public string $targetUserId,
    ) {}
}
