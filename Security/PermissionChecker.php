<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Security;

use SovereignStack\Lms\Model\Identity\ValueObject\PermissionCode;
use SovereignStack\Lms\Model\Identity\ValueObject\UserId;
use SovereignStack\Lms\Model\Shared\ValueObject\OrganisationIdReference;
use SovereignStack\Lms\Repository\Identity\RoleRepositoryInterface;
use SovereignStack\Lms\Service\Identity\Contract\PermissionCheckerInterface;
use SovereignStack\Lms\Support\Exception\ForbiddenException;

final class PermissionChecker implements PermissionCheckerInterface
{
    /**
     * Grants are memoized per (user, organisation) pair for the lifetime of
     * this instance. Under PHP-FPM the service container is rebuilt for every
     * request, so the cache is request-scoped and repeated can()/require()
     * calls within one request cost a single database round trip instead of
     * one each. Invalid identifiers are never cached; they return false
     * directly without hitting the repository.
     *
     * @var array<string, list<PermissionCode>>
     */
    private array $grantedPermissions = [];

    public function __construct(
        private RoleRepositoryInterface $roles,
    ) {}

    public function can(string $userId, string $permission, ?string $organisationId = null): bool
    {
        try {
            $user = UserId::fromString($userId);
            $code = PermissionCode::fromString($permission);
            $organisation = null === $organisationId
                ? null
                : OrganisationIdReference::fromString($organisationId);
        } catch (\InvalidArgumentException) {
            return false;
        }

        foreach ($this->permissionsFor($user, $organisation) as $granted) {
            if ($granted->equals($code)) {
                return true;
            }
        }

        return false;
    }

    public function require(string $userId, string $permission, ?string $organisationId = null): void
    {
        if (!$this->can($userId, $permission, $organisationId)) {
            throw new ForbiddenException();
        }
    }

    /**
     * @return list<PermissionCode>
     */
    private function permissionsFor(UserId $user, ?OrganisationIdReference $organisation): array
    {
        $cacheKey = $user->value() . '|' . (null === $organisation ? '' : $organisation->value());

        return $this->grantedPermissions[$cacheKey] ??= $this->roles->permissionsForUser($user, $organisation);
    }
}
