<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Repository\Course;

use SovereignStack\Lms\Model\Course\Entity\CourseInstructor;
use SovereignStack\Lms\Model\Course\ValueObject\CourseId;
use SovereignStack\Lms\Model\Shared\ValueObject\UserIdInterface;

interface CourseInstructorRepositoryInterface
{
    public function save(CourseInstructor $instructor): void;

    public function findByCourseAndUser(CourseId $courseId, UserIdInterface $userId): ?CourseInstructor;

    /**
     * @return list<CourseInstructor>
     */
    public function listByCourse(CourseId $courseId): array;
}
