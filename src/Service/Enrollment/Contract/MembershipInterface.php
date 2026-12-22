<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Enrollment\Contract;

interface MembershipInterface
{
    public function isActiveMember(string $userId, string $organisationId): bool;
}
