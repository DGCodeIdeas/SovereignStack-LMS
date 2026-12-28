<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Repository\Identity;

use SovereignStack\Lms\Model\Identity\Entity\UserToken;
use SovereignStack\Lms\Model\Identity\Enum\TokenPurpose;
use SovereignStack\Lms\Model\Identity\ValueObject\UserId;

interface UserTokenRepositoryInterface
{
    public function replaceActiveForPurpose(UserId $userId, TokenPurpose $purpose, UserToken $token): void;

    public function findByHash(string $tokenHash): ?UserToken;

    /**
     * @throws \SovereignStack\Lms\Model\Identity\Exception\TokenInvalidException when the stored token row has already been consumed
     */
    public function markConsumed(UserToken $token): void;

    public function deleteExpired(\DateTimeImmutable $before): int;
}
