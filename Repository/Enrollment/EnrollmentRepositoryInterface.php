<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Repository\Enrollment;

use SovereignStack\Lms\Model\Enrollment\Entity\Enrollment;
use SovereignStack\Lms\Model\Enrollment\ValueObject\EnrollmentId;
use SovereignStack\Lms\Model\Shared\ValueObject\UserIdInterface;

interface EnrollmentRepositoryInterface
{
    public function save(Enrollment $enrollment): void;

    public function findById(EnrollmentId $id): ?Enrollment;

    public function findForUpdate(EnrollmentId $id): ?Enrollment;

    public function findActiveByLearnerAndCourse(UserIdInterface $learnerUserId, string $courseId): ?Enrollment;

    /**
     * @return list<Enrollment>
     */
    public function listForLearner(UserIdInterface $learnerUserId): array;

    /**
     * @return list<Enrollment>
     */
    public function listForCourse(string $courseId): array;
}
