<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Repository\Course;

use SovereignStack\Lms\Model\Course\Entity\CourseVersion;
use SovereignStack\Lms\Model\Course\ValueObject\CourseId;
use SovereignStack\Lms\Model\Course\ValueObject\CourseVersionId;

interface CourseVersionRepositoryInterface
{
    public function save(CourseVersion $version): void;

    public function findById(CourseVersionId $id): ?CourseVersion;

    public function findDraftByCourse(CourseId $courseId): ?CourseVersion;

    public function findLatestForUpdate(CourseId $courseId): ?CourseVersion;

    public function nextVersionNumber(CourseId $courseId): int;

    /**
     * @return list<CourseVersion>
     */
    public function listByCourse(CourseId $courseId): array;
}
