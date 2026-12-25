<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Repository\Identity;

use SovereignStack\Lms\Model\Identity\Entity\UserProfile;
use SovereignStack\Lms\Model\Identity\ValueObject\UserId;

interface UserProfileRepositoryInterface
{
    public function save(UserProfile $profile): void;

    public function findByUserId(UserId $userId): ?UserProfile;
}
