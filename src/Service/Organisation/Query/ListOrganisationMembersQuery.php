<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Organisation\Query;

final readonly class ListOrganisationMembersQuery
{
    public function __construct(
        public string $actorUserId,
        public string $organisationId,
    ) {}
}
