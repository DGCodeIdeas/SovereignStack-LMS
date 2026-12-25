<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Repository\Organisation;

use SovereignStack\Lms\Model\Organisation\Entity\Membership;
use SovereignStack\Lms\Model\Organisation\ValueObject\OrganisationId;
use SovereignStack\Lms\Model\Shared\ValueObject\UserIdInterface;

interface MembershipRepositoryInterface
{
    public function save(Membership $membership): void;

    public function findByOrganisationAndUser(OrganisationId $organisationId, UserIdInterface $userId): ?Membership;

    /**
     * @return list<Membership>
     */
    public function listForUser(UserIdInterface $userId): array;

    /**
     * @return list<Membership>
     */
    public function listForOrganisation(OrganisationId $organisationId): array;
}
