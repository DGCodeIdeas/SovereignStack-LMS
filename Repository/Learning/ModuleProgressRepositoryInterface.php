<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Repository\Learning;

use SovereignStack\Lms\Model\Learning\Entity\ModuleProgress;
use SovereignStack\Lms\Model\Learning\ValueObject\ModuleProgressId;

interface ModuleProgressRepositoryInterface
{
    public function save(ModuleProgress $progress): void;

    public function findById(ModuleProgressId $id): ?ModuleProgress;

    public function findByEnrollmentAndModule(string $enrollmentId, string $courseModuleId): ?ModuleProgress;

    public function findForUpdate(string $enrollmentId, string $courseModuleId): ?ModuleProgress;

    /**
     * @return list<ModuleProgress>
     */
    public function listByEnrollment(string $enrollmentId): array;
}
