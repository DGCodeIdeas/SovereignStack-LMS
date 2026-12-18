<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Identity;

use SovereignStack\Lms\Identity\Application\Command\AssignRoleCommand;
use SovereignStack\Lms\Identity\Application\Command\DeactivateUserCommand;
use SovereignStack\Lms\Identity\Application\Command\ReactivateUserCommand;
use SovereignStack\Lms\Identity\Application\Command\RevokeRoleCommand;
use SovereignStack\Lms\Identity\Application\Command\SuspendUserCommand;
use SovereignStack\Lms\Identity\Application\Contract\PermissionCheckerInterface;
use SovereignStack\Lms\Identity\Application\Contract\UserOrganisationsInterface;
use SovereignStack\Lms\Identity\Application\Enum\StatusChangeResult;
use SovereignStack\Lms\Model\Identity\Entity\User;
use SovereignStack\Lms\Model\Identity\Entity\UserProfile;
use SovereignStack\Lms\Model\Identity\Enum\UserStatus;
use SovereignStack\Lms\Model\Identity\Exception\LastPlatformAdministratorException;
use SovereignStack\Lms\Model\Identity\Exception\UserNotFoundException;
use SovereignStack\Lms\Model\Identity\ValueObject\PermissionCode;
use SovereignStack\Lms\Model\Identity\ValueObject\RoleIdentifier;
use SovereignStack\Lms\Model\Identity\ValueObject\UserId;
use SovereignStack\Lms\Model\Shared\ValueObject\OrganisationIdInterface;
use SovereignStack\Lms\Model\Shared\ValueObject\OrganisationIdReference;
use SovereignStack\Lms\Repository\Identity\RoleRepositoryInterface;
use SovereignStack\Lms\Repository\Identity\UserProfileRepositoryInterface;
use SovereignStack\Lms\Repository\Identity\UserRepositoryInterface;
use SovereignStack\Lms\Shared\Application\Exception\ValidationException;
use SovereignStack\Lms\Support\Audit\AuditLoggerInterface;
use SovereignStack\Lms\Support\Clock\ClockInterface;
use SovereignStack\Lms\Support\Database\TransactionManagerInterface;

final readonly class AdminService
{
    public function __construct(
        private PermissionCheckerInterface $permissions,
        private UserRepositoryInterface $users,
        private UserProfileRepositoryInterface $profiles,
        private RoleRepositoryInterface $roles,
        private UserOrganisationsInterface $organisations,
        private AuditLoggerInterface $audit,
        private TransactionManagerInterface $transactions,
        private ClockInterface $clock,
    ) {}

    /**
     * @return array{
     *     users: list<array<string, mixed>>,
     *     total: int,
     *     roles: list<array<string, mixed>>
     * }
     */
    public function searchUsers(
        string $query,
        int $limit,
        int $offset,
        ?string $status,
        ?string $role,
    ): array {
        return [
            'users' => $this->users->search($query, $limit, $offset, $status, $role),
            'total' => $this->users->countSearch($query, $status, $role),
            'roles' => $this->roles->listAll(),
        ];
    }

    /**
     * @return array{
     *     user: User,
     *     profile: null|UserProfile,
     *     assignments: list<array<string, mixed>>,
     *     roles: list<array<string, mixed>>,
     *     organisations: list<array<string, mixed>>,
     *     is_self: bool
     * }
     */
    public function userDetail(string $userId, string $actorId): array
    {
        $targetId = $this->userId($userId);
        $user = $this->users->findById($targetId) ?? throw UserNotFoundException::forId($userId);

        return [
            'user' => $user,
            'profile' => $this->profiles->findByUserId($targetId),
            'assignments' => $this->roles->assignmentsForUser($targetId),
            'roles' => $this->roles->listAll(),
            'organisations' => $this->organisations->forUser($targetId->value()),
            'is_self' => $actorId === $targetId->value(),
        ];
    }

    public function assignRole(AssignRoleCommand $command): bool
    {
        $this->permissions->require($command->actorUserId, 'user.roles.assign', $command->organisationId);

        $targetId = $this->userId($command->targetUserId);
        $role = $this->role($command->roleCode);
        $organisation = null === $command->organisationId
            ? null
            : OrganisationIdReference::fromString($command->organisationId);

        if (RoleIdentifier::PLATFORM_ADMIN === $role->value() && null !== $organisation) {
            throw ValidationException::withErrors([
                'role' => ['The platform administrator role must be assigned globally.'],
            ]);
        }

        if (null !== $organisation && !$this->isMemberOf($targetId, $organisation->value())) {
            throw ValidationException::withErrors([
                'organisation_id' => ['The user is not a member of that organisation.'],
            ]);
        }

        return $this->transactions->transactional(function () use ($command, $targetId, $role, $organisation): bool {
            // Administrative role assignment takes the role-row lock first, then
            // reads and writes. Registration's automatic lms:learner assignment
            // is intentionally not part of this lock order: it uses a different
            // role row, is high-frequency, and has no last-administrator guard.
            $this->roles->lockRole($role);

            if (null === $this->users->findById($targetId)) {
                throw UserNotFoundException::forId($command->targetUserId);
            }

            $assigned = $this->roles->assign(
                $targetId,
                $role,
                $organisation,
                $this->userId($command->actorUserId),
                $this->clock->now(),
            );

            if ($assigned) {
                $this->audit->record(
                    'user.role_assigned',
                    $command->actorUserId,
                    $command->organisationId,
                    'user',
                    $targetId->value(),
                    ['role' => $role->value(), 'organisation_id' => $command->organisationId],
                );
            }

            return $assigned;
        });
    }

    public function revokeRole(RevokeRoleCommand $command): bool
    {
        $this->permissions->require($command->actorUserId, PermissionCode::USER_ROLES_ASSIGN, $command->organisationId);

        $targetId = $this->userId($command->targetUserId);
        $role = $this->role($command->roleCode);
        $organisation = $this->organisation($command->organisationId);

        return $this->transactions->transactional(function () use ($command, $targetId, $role, $organisation): bool {
            // The lock must be the first statement in the transaction. A plain
            // SELECT before it would establish a REPEATABLE READ snapshot and
            // make the later count stale.
            $this->roles->lockRole($role);

            $target = $this->users->findById($targetId)
                ?? throw UserNotFoundException::forId($command->targetUserId);

            if (!$this->hasAssignment($targetId, $role, $organisation)) {
                return false;
            }

            if (null === $organisation
                && RoleIdentifier::PLATFORM_ADMIN === $role->value()
                && UserStatus::ACTIVE === $target->status()
                && $this->roles->countActiveUsersWithRole($role) <= 1) {
                throw LastPlatformAdministratorException::cannotRevoke();
            }

            $this->roles->revoke($targetId, $role, $organisation);

            $this->audit->record(
                'user.role_revoked',
                $command->actorUserId,
                $command->organisationId,
                'user',
                $targetId->value(),
                ['role' => $role->value(), 'organisation_id' => $command->organisationId],
            );

            return true;
        });
    }

    public function suspendUser(SuspendUserCommand $command): StatusChangeResult
    {
        $this->permissions->require($command->actorUserId, 'user.manage');

        $targetId = $this->userId($command->targetUserId);

        return $this->transactions->transactional(function () use ($command, $targetId): StatusChangeResult {
            $this->roles->lockRole(RoleIdentifier::fromString(RoleIdentifier::PLATFORM_ADMIN));

            $user = $this->users->findForUpdate($targetId)
                ?? throw UserNotFoundException::forId($command->targetUserId);

            if (UserStatus::ACTIVE !== $user->status()) {
                return UserStatus::SUSPENDED === $user->status()
                    ? StatusChangeResult::ALREADY_TARGET
                    : StatusChangeResult::INACTIVE_OTHER;
            }

            if ($this->isGlobalPlatformAdmin($user)
                && $this->roles->countActiveUsersWithRole(RoleIdentifier::fromString(RoleIdentifier::PLATFORM_ADMIN)) <= 1) {
                throw LastPlatformAdministratorException::cannotSuspend();
            }

            $user->suspend($this->clock->now());
            $this->users->save($user);
            $this->audit->record('user.suspended', $command->actorUserId, null, 'user', $targetId->value());

            return StatusChangeResult::CHANGED;
        });
    }

    public function deactivateUser(DeactivateUserCommand $command): StatusChangeResult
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

    public function reactivateUser(ReactivateUserCommand $command): bool
    {
        $this->permissions->require($command->actorUserId, 'user.manage');

        return $this->transactions->transactional(function () use ($command): bool {
            $this->roles->lockRole(RoleIdentifier::fromString(RoleIdentifier::PLATFORM_ADMIN));

            $targetId = $this->userId($command->targetUserId);
            $user = $this->users->findForUpdate($targetId) ?? throw UserNotFoundException::forId($command->targetUserId);

            if (!$user->reactivate($this->clock->now())) {
                return false;
            }

            $this->users->save($user);

            $this->audit->record('user.reactivated', $command->actorUserId, null, 'user', $targetId->value());

            return true;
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

    private function isMemberOf(UserId $userId, string $organisationId): bool
    {
        $allowed = array_column($this->organisations->forUser($userId->value()), 'id');

        return in_array($organisationId, $allowed, true);
    }

    private function hasAssignment(
        UserId $userId,
        RoleIdentifier $role,
        ?OrganisationIdInterface $organisation,
    ): bool {
        $organisationValue = $organisation?->value();

        foreach ($this->roles->assignmentsForUser($userId) as $assignment) {
            if ($assignment['roleCode'] === $role->value()
                && $assignment['organisationId'] === $organisationValue) {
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

    private function role(string $code): RoleIdentifier
    {
        try {
            return RoleIdentifier::fromString($code);
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withErrors(['role' => [$exception->getMessage()]]);
        }
    }

    private function organisation(?string $value): ?OrganisationIdInterface
    {
        if (null === $value) {
            return null;
        }

        try {
            return OrganisationIdReference::fromString($value);
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withErrors(['organisation' => [$exception->getMessage()]]);
        }
    }
}
