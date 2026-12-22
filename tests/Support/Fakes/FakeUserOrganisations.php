<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Support\Fakes;

use SovereignStack\Lms\Service\Organisation\Contract\UserOrganisationsInterface;

final class FakeUserOrganisations implements UserOrganisationsInterface
{
    /**
     * @param array<string, list<array{id: string, name: string, slug: string}>> $organisations
     */
    public function __construct(
        private readonly array $organisations = [],
    ) {}

    public function forUser(string $userId): array
    {
        return $this->organisations[$userId] ?? [];
    }
}
