<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Repository\Organisation;

use SovereignStack\Lms\Model\Organisation\Entity\Organisation;
use SovereignStack\Lms\Model\Organisation\ValueObject\OrganisationId;
use SovereignStack\Lms\Model\Shared\ValueObject\UserIdInterface;

interface OrganisationRepositoryInterface
{
    public function save(Organisation $organisation): void;

    public function findById(OrganisationId $id): ?Organisation;

    public function findBySlug(string $slug): ?Organisation;

    /**
     * @return list<Organisation>
     */
    public function listForUser(UserIdInterface $userId): array;
}
