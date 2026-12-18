<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Organisation;

use SovereignStack\Lms\Model\Organisation\Entity\Organisation;
use SovereignStack\Lms\Model\Shared\ValueObject\UserIdReference;
use SovereignStack\Lms\Repository\Organisation\OrganisationRepositoryInterface;
use SovereignStack\Lms\Service\Organisation\Contract\UserOrganisationsInterface;

/**
 * Projects active organisation memberships into the plain arrays other
 * presentation layers render. Invalid user identifiers yield no organisations
 * rather than leaking a value-object exception to the caller.
 */
final readonly class UserOrganisationsAdapter implements UserOrganisationsInterface
{
    public function __construct(
        private OrganisationRepositoryInterface $organisations,
    ) {}

    public function forUser(string $userId): array
    {
        try {
            $user = UserIdReference::fromString($userId);
        } catch (\InvalidArgumentException) {
            return [];
        }

        return array_map(
            static fn (Organisation $organisation): array => [
                'id' => $organisation->id()->value(),
                'name' => $organisation->name(),
                'slug' => $organisation->slug(),
            ],
            $this->organisations->listForUser($user),
        );
    }
}
