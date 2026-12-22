<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Enrollment\Contract;

use SovereignStack\Lms\Support\Exception\ConflictException;

interface CompletionErrorsInterface
{
    public function emptyCourse(string $versionId): ConflictException;

    /**
     * @param list<string> $moduleIds
     */
    public function incompleteModules(array $moduleIds): ConflictException;
}
