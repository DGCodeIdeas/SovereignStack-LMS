<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Learning\Contract;

interface RequiredModulesInterface
{
    /**
     * @return list<string>
     */
    public function requiredModuleIds(string $courseVersionId): array;
}
