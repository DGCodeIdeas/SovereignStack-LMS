<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Enrollment\Query;

final readonly class ListEnrollmentsQuery
{
    public function __construct(
        public string $actorUserId,
    ) {}
}
