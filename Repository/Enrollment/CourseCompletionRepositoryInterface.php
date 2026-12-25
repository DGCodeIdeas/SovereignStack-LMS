<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Repository\Enrollment;

use SovereignStack\Lms\Model\Enrollment\Entity\CourseCompletion;

interface CourseCompletionRepositoryInterface
{
    public function save(CourseCompletion $completion): void;

    public function findByEnrollment(string $enrollmentId): ?CourseCompletion;

    public function existsForEnrollment(string $enrollmentId): bool;
}
