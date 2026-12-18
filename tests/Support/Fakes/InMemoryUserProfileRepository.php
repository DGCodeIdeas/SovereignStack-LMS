<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Support\Fakes;

use SovereignStack\Lms\Model\Identity\Entity\UserProfile;
use SovereignStack\Lms\Model\Identity\ValueObject\UserId;
use SovereignStack\Lms\Repository\Identity\UserProfileRepositoryInterface;

final class InMemoryUserProfileRepository implements UserProfileRepositoryInterface
{
    /**
     * @var array<string, UserProfile>
     */
    private array $profiles = [];

    public function save(UserProfile $profile): void
    {
        $this->profiles[$profile->userId()->value()] = $profile;
    }

    public function findByUserId(UserId $userId): ?UserProfile
    {
        return $this->profiles[$userId->value()] ?? null;
    }
}
