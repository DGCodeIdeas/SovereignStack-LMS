<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Repository\Course;

use SovereignStack\Lms\Model\Course\Entity\CourseCategory;
use SovereignStack\Lms\Model\Course\ValueObject\CourseCategoryId;
use SovereignStack\Lms\Model\Shared\ValueObject\OrganisationIdInterface;

interface CourseCategoryRepositoryInterface
{
    public function save(CourseCategory $category): void;

    public function findById(CourseCategoryId $id): ?CourseCategory;

    public function findByOrganisationAndSlug(OrganisationIdInterface $organisationId, string $slug): ?CourseCategory;

    /**
     * @return list<CourseCategory>
     */
    public function listByOrganisation(OrganisationIdInterface $organisationId): array;
}
