<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Security;

/**
 * Implemented by the identity security user so presentation layers in other
 * modules can read the authenticated domain user id without importing the
 * identity module directly.
 */
interface SecurityUserAwareInterface
{
    public function securityUserId(): string;
}
