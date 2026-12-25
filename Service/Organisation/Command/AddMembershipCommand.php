<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Organisation\Command;

final readonly class AddMembershipCommand
{
    public function __construct(
        public string $actorUserId,
        public string $organisationId,
        public string $userId,
    ) {}
}
