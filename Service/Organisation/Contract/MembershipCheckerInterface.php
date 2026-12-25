<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Organisation\Contract;

interface MembershipCheckerInterface
{
    public function isActiveMember(string $userId, string $organisationId): bool;
}
