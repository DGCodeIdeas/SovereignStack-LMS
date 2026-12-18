<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Identity\Application\Handler;

use SovereignStack\Lms\Identity\Application\Query\GetUserQuery;
use SovereignStack\Lms\Model\Identity\Exception\UserNotFoundException;
use SovereignStack\Lms\Model\Identity\ValueObject\RoleIdentifier;
use SovereignStack\Lms\Model\Identity\ValueObject\UserId;
use SovereignStack\Lms\Repository\Identity\RoleRepositoryInterface;
use SovereignStack\Lms\Repository\Identity\UserProfileRepositoryInterface;
use SovereignStack\Lms\Repository\Identity\UserRepositoryInterface;

final readonly class GetUserHandler
{
    public function __construct(
        private UserRepositoryInterface $users,
        private UserProfileRepositoryInterface $profiles,
        private RoleRepositoryInterface $roles,
    ) {}

    /**
     * @return array{
     *     id: string,
     *     email: string,
     *     status: string,
     *     displayName: string,
     *     roles: list<string>
     * }
     */
    public function __invoke(GetUserQuery $query): array
    {
        try {
            $userId = UserId::fromString($query->userId);
        } catch (\InvalidArgumentException) {
            throw UserNotFoundException::forId($query->userId);
        }

        $user = $this->users->findById($userId) ?? throw UserNotFoundException::forId($query->userId);
        $profile = $this->profiles->findByUserId($userId);

        return [
            'id' => $user->id()->value(),
            'email' => $user->email()->value(),
            'status' => $user->status()->value,
            'displayName' => $profile?->displayName() ?? '',
            'roles' => array_map(
                static fn (RoleIdentifier $role): string => $role->value(),
                $this->roles->rolesForUser($userId),
            ),
        ];
    }
}
