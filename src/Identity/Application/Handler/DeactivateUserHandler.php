<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Identity\Application\Handler;

use SovereignStack\Lms\Identity\Application\Command\DeactivateUserCommand;
use SovereignStack\Lms\Identity\Application\Contract\PermissionCheckerInterface;
use SovereignStack\Lms\Identity\Application\Enum\StatusChangeResult;
use SovereignStack\Lms\Identity\Domain\Entity\User;
use SovereignStack\Lms\Identity\Domain\Enum\UserStatus;
use SovereignStack\Lms\Identity\Domain\Exception\LastPlatformAdministratorException;
use SovereignStack\Lms\Identity\Domain\Exception\UserNotFoundException;
use SovereignStack\Lms\Identity\Domain\Repository\RoleRepositoryInterface;
use SovereignStack\Lms\Identity\Domain\Repository\UserRepositoryInterface;
use SovereignStack\Lms\Identity\Domain\ValueObject\RoleIdentifier;
use SovereignStack\Lms\Identity\Domain\ValueObject\UserId;
use SovereignStack\Lms\Shared\Application\Audit\AuditLoggerInterface;
use SovereignStack\Lms\Shared\Application\Transaction\TransactionManagerInterface;
use SovereignStack\Lms\Shared\Domain\Clock\ClockInterface;

final readonly class DeactivateUserHandler
{
    public function __construct(
        private PermissionCheckerInterface $permissions,
        private UserRepositoryInterface $users,
        private RoleRepositoryInterface $roles,
        private AuditLoggerInterface $audit,
        private TransactionManagerInterface $transactions,
        private ClockInterface $clock,
    ) {}

    public function __invoke(DeactivateUserCommand $command): StatusChangeResult
    {
        $this->permissions->require($command->actorUserId, 'user.manage');

        $targetId = $this->userId($command->targetUserId);

        return $this->transactions->transactional(function () use ($command, $targetId): StatusChangeResult {
            $this->roles->lockRole(RoleIdentifier::fromString(RoleIdentifier::PLATFORM_ADMIN));

            $user = $this->users->findForUpdate($targetId)
                ?? throw UserNotFoundException::forId($command->targetUserId);

            if (UserStatus::ACTIVE !== $user->status()) {
                return UserStatus::DEACTIVATED === $user->status()
                    ? StatusChangeResult::ALREADY_TARGET
                    : StatusChangeResult::INACTIVE_OTHER;
            }

            if ($this->isGlobalPlatformAdmin($user)
                && $this->roles->countActiveUsersWithRole(RoleIdentifier::fromString(RoleIdentifier::PLATFORM_ADMIN)) <= 1) {
                throw LastPlatformAdministratorException::cannotDeactivate();
            }

            $user->deactivate($this->clock->now());
            $this->users->save($user);
            $this->audit->record('user.deactivated', $command->actorUserId, null, 'user', $targetId->value());

            return StatusChangeResult::CHANGED;
        });
    }

    private function isGlobalPlatformAdmin(User $user): bool
    {
        foreach ($this->roles->rolesForUser($user->id()) as $role) {
            if (RoleIdentifier::PLATFORM_ADMIN === $role->value()) {
                return true;
            }
        }

        return false;
    }

    private function userId(string $value): UserId
    {
        try {
            return UserId::fromString($value);
        } catch (\InvalidArgumentException) {
            throw UserNotFoundException::forId($value);
        }
    }
}
