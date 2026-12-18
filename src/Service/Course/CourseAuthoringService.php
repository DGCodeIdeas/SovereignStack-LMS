<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Course;

use SovereignStack\Lms\Course\Application\Command\AddLessonCommand;
use SovereignStack\Lms\Course\Application\Command\AddModuleCommand;
use SovereignStack\Lms\Course\Application\Command\AssignInstructorCommand;
use SovereignStack\Lms\Course\Application\Command\CreateCourseCommand;
use SovereignStack\Lms\Course\Application\Command\RemoveLessonCommand;
use SovereignStack\Lms\Course\Application\Command\RemoveModuleCommand;
use SovereignStack\Lms\Course\Application\Command\ReorderLessonsCommand;
use SovereignStack\Lms\Course\Application\Command\ReorderModulesCommand;
use SovereignStack\Lms\Course\Application\Command\SaveLessonContentCommand;
use SovereignStack\Lms\Course\Application\Command\UpdateCourseCommand;
use SovereignStack\Lms\Course\Application\Contract\HtmlSanitizerInterface;
use SovereignStack\Lms\Course\Application\Contract\UserOrganisationsInterface;
use SovereignStack\Lms\Course\Application\Contract\UserSearchInterface;
use SovereignStack\Lms\Course\Application\Query\GetCourseQuery;
use SovereignStack\Lms\Course\Application\Query\ListCoursesQuery;
use SovereignStack\Lms\Course\Application\Security\CourseAccessPolicy;
use SovereignStack\Lms\Course\Application\Support\CourseVersionResolver;
use SovereignStack\Lms\Course\Application\Support\Identifiers;
use SovereignStack\Lms\Model\Course\Entity\Course;
use SovereignStack\Lms\Model\Course\Entity\CourseInstructor;
use SovereignStack\Lms\Model\Course\Entity\CourseModule;
use SovereignStack\Lms\Model\Course\Entity\CourseVersion;
use SovereignStack\Lms\Model\Course\Entity\Lesson;
use SovereignStack\Lms\Model\Course\Entity\LessonContent;
use SovereignStack\Lms\Model\Course\Enum\CourseVisibility;
use SovereignStack\Lms\Model\Course\Exception\CourseModuleNotFoundException;
use SovereignStack\Lms\Model\Course\Exception\CourseNotFoundException;
use SovereignStack\Lms\Model\Course\Exception\DuplicateCourseSlugException;
use SovereignStack\Lms\Model\Course\Exception\InvalidCourseContentException;
use SovereignStack\Lms\Model\Course\Exception\LessonNotFoundException;
use SovereignStack\Lms\Model\Course\ValueObject\CourseId;
use SovereignStack\Lms\Model\Course\ValueObject\CourseInstructorId;
use SovereignStack\Lms\Model\Course\ValueObject\CourseModuleId;
use SovereignStack\Lms\Model\Course\ValueObject\CourseVersionId;
use SovereignStack\Lms\Model\Course\ValueObject\LessonId;
use SovereignStack\Lms\Model\Shared\ValueObject\OrganisationIdReference;
use SovereignStack\Lms\Model\Shared\ValueObject\UserIdReference;
use SovereignStack\Lms\Repository\Course\CourseInstructorRepositoryInterface;
use SovereignStack\Lms\Repository\Course\CourseModuleRepositoryInterface;
use SovereignStack\Lms\Repository\Course\CourseRepositoryInterface;
use SovereignStack\Lms\Repository\Course\CourseVersionRepositoryInterface;
use SovereignStack\Lms\Repository\Course\LessonContentRepositoryInterface;
use SovereignStack\Lms\Repository\Course\LessonRepositoryInterface;
use SovereignStack\Lms\Shared\Application\Exception\ForbiddenException;
use SovereignStack\Lms\Shared\Application\Exception\NotFoundException;
use SovereignStack\Lms\Shared\Application\Exception\ValidationException;
use SovereignStack\Lms\Support\Audit\AuditLoggerInterface;
use SovereignStack\Lms\Support\Clock\ClockInterface;
use SovereignStack\Lms\Support\Database\TransactionManagerInterface;
use SovereignStack\Lms\Support\Identifier\UuidGeneratorInterface;

final readonly class CourseAuthoringService
{
    public function __construct(
        private UserOrganisationsInterface $organisations,
        private UserSearchInterface $userSearch,
        private CourseAccessPolicy $policy,
        private CourseVersionResolver $versionResolver,
        private CourseRepositoryInterface $courses,
        private CourseVersionRepositoryInterface $versions,
        private CourseModuleRepositoryInterface $modules,
        private LessonRepositoryInterface $lessons,
        private LessonContentRepositoryInterface $contents,
        private CourseInstructorRepositoryInterface $instructors,
        private HtmlSanitizerInterface $sanitizer,
        private AuditLoggerInterface $audit,
        private UuidGeneratorInterface $uuid,
        private ClockInterface $clock,
        private TransactionManagerInterface $transactions,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function listVisibleCourses(string $actorId): array
    {
        $byId = [];
        $organisationNames = [];

        foreach ($this->organisations->forUser($actorId) as $organisation) {
            $organisationNames[$organisation['id']] = $organisation['name'];

            try {
                $courses = $this->listCourses(new ListCoursesQuery($actorId, $organisation['id']));
            } catch (ForbiddenException) {
                continue;
            }

            foreach ($courses as $course) {
                if (isset($byId[$course['id']])) {
                    continue;
                }

                try {
                    $detail = $this->getCourse(new GetCourseQuery($actorId, $course['id']));
                } catch (ForbiddenException|NotFoundException) {
                    continue;
                }

                $version = $detail['version'];

                $byId[$course['id']] = [
                    'id' => $detail['id'],
                    'organisationId' => $detail['organisationId'],
                    'organisationName' => $organisationNames[$detail['organisationId']] ?? '',
                    'slug' => $detail['slug'],
                    'title' => $version['title'] ?? '',
                    'status' => $version['status'] ?? 'none',
                    'versionNumber' => $version['versionNumber'] ?? null,
                    'currentPublishedVersionId' => $detail['currentPublishedVersionId'],
                    'visibility' => $detail['visibility'],
                ];
            }
        }

        $result = array_values($byId);
        usort(
            $result,
            static fn (array $left, array $right): int => strcmp((string) $left['title'], (string) $right['title']),
        );

        return $result;
    }

    /**
     * @return list<array{id: string, name: string, slug: string}>
     */
    public function organisationsFor(string $actorId): array
    {
        return $this->organisations->forUser($actorId);
    }

    /**
     * @return list<array{
     *     id: string,
     *     slug: string,
     *     currentPublishedVersionId: null|string,
     *     visibility: string,
     *     updatedAt: string
     * }>
     */
    public function listCourses(ListCoursesQuery $query): array
    {
        $this->policy->requireList($query->actorUserId, $query->organisationId);

        try {
            $organisationId = OrganisationIdReference::fromString($query->organisationId);
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withErrors(['organisationId' => [$exception->getMessage()]]);
        }

        return array_map(
            static fn (Course $course): array => [
                'id' => $course->id()->value(),
                'slug' => $course->slug(),
                'currentPublishedVersionId' => $course->currentPublishedVersionId(),
                'visibility' => $course->visibility()->value,
                'updatedAt' => $course->updatedAt()->format(\DATE_ATOM),
            ],
            $this->courses->listByOrganisation($organisationId),
        );
    }

    /**
     * @return array{
     *     id: string,
     *     organisationId: string,
     *     ownerUserId: string,
     *     slug: string,
     *     visibility: string,
     *     currentPublishedVersionId: null|string,
     *     version: null|array{
     *         id: string,
     *         versionNumber: int,
     *         title: string,
     *         description: null|string,
     *         status: string,
     *         modules: list<array{
     *             id: string,
     *             title: string,
     *             description: null|string,
     *             position: int,
     *             isRequired: bool,
     *             lessons: list<array{
     *                 id: string,
     *                 title: string,
     *                 position: int,
     *                 content: null|array{html: string, metadata: array<string, mixed>}
     *             }>
     *         }>
     *     }
     * }
     */
    public function getCourse(GetCourseQuery $query): array
    {
        $courseId = Identifiers::courseId($query->courseId);
        $course = $this->courses->findById($courseId) ?? throw CourseNotFoundException::forId($query->courseId);

        $this->policy->requireView($query->actorUserId, $course);

        $version = $this->editableVersion($course);

        return [
            'id' => $course->id()->value(),
            'organisationId' => $course->organisationId()->value(),
            'ownerUserId' => $course->ownerUserId()->value(),
            'slug' => $course->slug(),
            'visibility' => $course->visibility()->value,
            'currentPublishedVersionId' => $course->currentPublishedVersionId(),
            'version' => null === $version ? null : $this->versionPayload($version),
        ];
    }

    /**
     * @return array{
     *     id: string,
     *     organisationId: string,
     *     ownerUserId: string,
     *     slug: string,
     *     visibility: string,
     *     currentPublishedVersionId: null|string,
     *     version: null|array{
     *         id: string,
     *         versionNumber: int,
     *         title: string,
     *         description: null|string,
     *         status: string,
     *         modules: list<array{
     *             id: string,
     *             title: string,
     *             description: null|string,
     *             position: int,
     *             isRequired: bool,
     *             lessons: list<array{
     *                 id: string,
     *                 title: string,
     *                 position: int,
     *                 content: null|array{html: string, metadata: array<string, mixed>}
     *             }>
     *         }>
     *     }
     * }
     */
    public function courseForEditing(string $actorId, string $courseId): array
    {
        return $this->getCourse(new GetCourseQuery($actorId, $courseId));
    }

    public function create(CreateCourseCommand $command): CourseId
    {
        $this->policy->requireCreate($command->actorUserId, $command->organisationId);

        $organisationId = $this->organisationId($command->organisationId);
        $owner = $this->userId($command->actorUserId);
        $slug = strtolower(trim($command->slug));

        if (null !== $this->courses->findByOrganisationAndSlug($organisationId, $slug)) {
            throw DuplicateCourseSlugException::forSlug($organisationId->value(), $slug);
        }

        $now = $this->clock->now();
        $courseId = CourseId::fromString($this->uuid->generate());
        $versionId = CourseVersionId::fromString($this->uuid->generate());

        try {
            $course = Course::create($courseId, $organisationId, $owner, $slug, CourseVisibility::ORGANISATION_ONLY, $now);
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withErrors(['slug' => [$exception->getMessage()]]);
        }

        try {
            $version = CourseVersion::createDraft(
                $versionId,
                $courseId,
                1,
                trim($command->title),
                $this->nullableDescription($command->description),
                $owner,
                $now,
            );
        } catch (InvalidCourseContentException $exception) {
            throw ValidationException::withErrors(['title' => [$exception->getMessage()]]);
        }

        $this->transactions->transactional(function () use ($command, $course, $organisationId, $courseId, $slug, $version, $versionId): void {
            $this->courses->save($course);
            $this->versions->save($version);

            $this->audit->record(
                'course.created',
                $command->actorUserId,
                $organisationId->value(),
                'course',
                $courseId->value(),
                ['slug' => $slug, 'version_id' => $versionId->value(), 'version_number' => 1],
            );
        });

        return $courseId;
    }

    public function update(UpdateCourseCommand $command): void
    {
        $courseId = Identifiers::courseId($command->courseId);
        $course = $this->courses->findById($courseId) ?? throw CourseNotFoundException::forId($command->courseId);

        $this->policy->requireEdit($command->actorUserId, $course);

        $version = $this->versionResolver->requireDraft($courseId);

        $slug = strtolower(trim($command->slug));
        $visibility = $this->visibility($command->visibility);

        if ($slug !== $course->slug()) {
            $existing = $this->courses->findByOrganisationAndSlug($course->organisationId(), $slug);

            if (null !== $existing && !$existing->id()->equals($courseId)) {
                throw DuplicateCourseSlugException::forSlug($course->organisationId()->value(), $slug);
            }
        }

        $now = $this->clock->now();

        try {
            $course->changeSlug($slug, $now);
            $version->updateDetails(trim($command->title), $this->nullableDescription($command->description));
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withErrors(['slug' => [$exception->getMessage()]]);
        } catch (InvalidCourseContentException $exception) {
            throw ValidationException::withErrors(['title' => [$exception->getMessage()]]);
        }

        $course->changeVisibility($visibility, $now);

        $this->transactions->transactional(function () use ($command, $course, $courseId, $slug, $version, $visibility): void {
            $this->courses->save($course);
            $this->versions->save($version);

            $this->audit->record(
                'course.updated',
                $command->actorUserId,
                $course->organisationId()->value(),
                'course',
                $courseId->value(),
                ['slug' => $slug, 'visibility' => $visibility->value, 'version_id' => $version->id()->value()],
            );
        });
    }

    public function addModule(AddModuleCommand $command): CourseModuleId
    {
        $courseId = Identifiers::courseId($command->courseId);
        $course = $this->courses->findById($courseId) ?? throw CourseNotFoundException::forId($command->courseId);

        $this->policy->requireEdit($command->actorUserId, $course);

        $version = $this->versionResolver->requireDraft($courseId);
        $moduleId = CourseModuleId::fromString($this->uuid->generate());

        try {
            $module = CourseModule::create(
                $moduleId,
                $version->id(),
                trim($command->title),
                $this->nullableDescription($command->description),
                $this->modules->nextPosition($version->id()),
                $command->isRequired,
                $this->clock->now(),
            );
        } catch (InvalidCourseContentException $exception) {
            throw ValidationException::withErrors(['module' => [$exception->getMessage()]]);
        }

        $this->transactions->transactional(function () use ($command, $course, $courseId, $version, $module, $moduleId): void {
            $this->modules->save($module);

            $this->audit->record(
                'course.module_added',
                $command->actorUserId,
                $course->organisationId()->value(),
                'course_module',
                $moduleId->value(),
                ['course_id' => $courseId->value(), 'version_id' => $version->id()->value(), 'position' => $module->position()],
            );
        });

        return $moduleId;
    }

    public function removeModule(RemoveModuleCommand $command): void
    {
        $courseId = Identifiers::courseId($command->courseId);
        $course = $this->courses->findById($courseId) ?? throw CourseNotFoundException::forId($command->courseId);

        $this->policy->requireEdit($command->actorUserId, $course);

        $version = $this->versionResolver->requireDraft($courseId);
        $moduleId = Identifiers::moduleId($command->moduleId);
        $module = $this->modules->findById($moduleId) ?? throw CourseModuleNotFoundException::forId($command->moduleId);

        if (!$module->courseVersionId()->equals($version->id())) {
            throw CourseModuleNotFoundException::forId($command->moduleId);
        }

        $now = $this->clock->now();

        $this->transactions->transactional(function () use ($command, $course, $courseId, $version, $moduleId, $now): void {
            $this->modules->delete($moduleId);
            $this->compactModulePositions($version->id(), $now);

            $this->audit->record(
                'course.module_removed',
                $command->actorUserId,
                $course->organisationId()->value(),
                'course_module',
                $moduleId->value(),
                ['course_id' => $courseId->value(), 'version_id' => $version->id()->value()],
            );
        });
    }

    /**
     * @return list<string>
     */
    public function reorderModules(ReorderModulesCommand $command): array
    {
        $courseId = Identifiers::courseId($command->courseId);
        $course = $this->courses->findById($courseId) ?? throw CourseNotFoundException::forId($command->courseId);

        $this->policy->requireEdit($command->actorUserId, $course);

        $version = $this->versionResolver->requireDraft($courseId);

        $moduleIds = array_map(
            static fn (string $id): CourseModuleId => Identifiers::moduleId($id),
            array_values($command->moduleIds),
        );

        $stored = $this->modules->listByVersion($version->id());
        $this->assertExactModuleSet($stored, $moduleIds);

        $ordered = array_map(static fn (CourseModuleId $id): string => $id->value(), $moduleIds);

        $this->transactions->transactional(function () use ($command, $course, $courseId, $version, $moduleIds, $ordered): void {
            $this->modules->reorder($version->id(), $moduleIds);

            $this->audit->record(
                'course.modules_reordered',
                $command->actorUserId,
                $course->organisationId()->value(),
                'course_module',
                $version->id()->value(),
                ['course_id' => $courseId->value(), 'module_ids' => implode(',', $ordered)],
            );
        });

        return $ordered;
    }

    public function addLesson(AddLessonCommand $command): LessonId
    {
        $courseId = Identifiers::courseId($command->courseId);
        $course = $this->courses->findById($courseId) ?? throw CourseNotFoundException::forId($command->courseId);

        $this->policy->requireEdit($command->actorUserId, $course);

        $version = $this->versionResolver->requireDraft($courseId);
        $module = $this->moduleInDraft($command->moduleId, $version->id());

        $lessonId = LessonId::fromString($this->uuid->generate());

        try {
            $lesson = Lesson::create(
                $lessonId,
                $module->id(),
                trim($command->title),
                $this->lessons->nextPosition($module->id()),
                $this->clock->now(),
            );
        } catch (InvalidCourseContentException $exception) {
            throw ValidationException::withErrors(['lesson' => [$exception->getMessage()]]);
        }

        $this->transactions->transactional(function () use ($command, $course, $courseId, $module, $lesson, $lessonId): void {
            $this->lessons->save($lesson);

            $this->audit->record(
                'course.lesson_added',
                $command->actorUserId,
                $course->organisationId()->value(),
                'lesson',
                $lessonId->value(),
                ['course_id' => $courseId->value(), 'module_id' => $module->id()->value(), 'position' => $lesson->position()],
            );
        });

        return $lessonId;
    }

    public function removeLesson(RemoveLessonCommand $command): void
    {
        $courseId = Identifiers::courseId($command->courseId);
        $course = $this->courses->findById($courseId) ?? throw CourseNotFoundException::forId($command->courseId);

        $this->policy->requireEdit($command->actorUserId, $course);

        $version = $this->versionResolver->requireDraft($courseId);
        $module = $this->moduleInDraft($command->moduleId, $version->id());

        $lessonId = Identifiers::lessonId($command->lessonId);
        $lesson = $this->lessons->findById($lessonId) ?? throw LessonNotFoundException::forId($command->lessonId);

        if (!$lesson->courseModuleId()->equals($module->id())) {
            throw LessonNotFoundException::forId($command->lessonId);
        }

        $now = $this->clock->now();

        $this->transactions->transactional(function () use ($command, $course, $courseId, $module, $lessonId, $now): void {
            $this->lessons->delete($lessonId);
            $this->compactLessonPositions($module->id(), $now);

            $this->audit->record(
                'course.lesson_removed',
                $command->actorUserId,
                $course->organisationId()->value(),
                'lesson',
                $lessonId->value(),
                ['course_id' => $courseId->value(), 'module_id' => $module->id()->value()],
            );
        });
    }

    /**
     * @return list<string>
     */
    public function reorderLessons(ReorderLessonsCommand $command): array
    {
        $courseId = Identifiers::courseId($command->courseId);
        $course = $this->courses->findById($courseId) ?? throw CourseNotFoundException::forId($command->courseId);

        $this->policy->requireEdit($command->actorUserId, $course);

        $version = $this->versionResolver->requireDraft($courseId);
        $module = $this->moduleInDraft($command->moduleId, $version->id());

        $lessonIds = array_map(
            static fn (string $id): LessonId => Identifiers::lessonId($id),
            array_values($command->lessonIds),
        );

        $stored = $this->lessons->listByModule($module->id());
        $this->assertExactLessonSet($stored, $lessonIds);

        $ordered = array_map(static fn (LessonId $id): string => $id->value(), $lessonIds);

        $this->transactions->transactional(function () use ($command, $course, $courseId, $module, $lessonIds, $ordered): void {
            $this->lessons->reorder($module->id(), $lessonIds);

            $this->audit->record(
                'course.lessons_reordered',
                $command->actorUserId,
                $course->organisationId()->value(),
                'lesson',
                $module->id()->value(),
                ['course_id' => $courseId->value(), 'lesson_ids' => implode(',', $ordered)],
            );
        });

        return $ordered;
    }

    public function saveLessonContent(SaveLessonContentCommand $command): void
    {
        $courseId = Identifiers::courseId($command->courseId);
        $course = $this->courses->findById($courseId) ?? throw CourseNotFoundException::forId($command->courseId);

        $this->policy->requireEdit($command->actorUserId, $course);

        $version = $this->versionResolver->requireDraft($courseId);

        $lessonId = Identifiers::lessonId($command->lessonId);
        $lesson = $this->lessons->findById($lessonId) ?? throw LessonNotFoundException::forId($command->lessonId);

        if (!$this->lessonBelongsToVersion($lesson, $version->id()->value())) {
            throw LessonNotFoundException::forId($command->lessonId);
        }

        $html = $this->sanitizer->sanitize($command->contentHtml);
        $now = $this->clock->now();
        $existing = $this->contents->findByLesson($lessonId);

        if (null === $existing) {
            $content = LessonContent::create($this->uuid->generate(), $lessonId, $html, $command->metadata, $now);
        } else {
            $content = $existing;
            $content->replaceContent($html, $command->metadata, $now);
        }

        $this->transactions->transactional(function () use ($command, $course, $courseId, $lessonId, $content, $html): void {
            $this->contents->save($content);

            $this->audit->record(
                'course.lesson_content_saved',
                $command->actorUserId,
                $course->organisationId()->value(),
                'lesson',
                $lessonId->value(),
                ['course_id' => $courseId->value(), 'content_id' => $content->id(), 'length' => \strlen($html)],
            );
        });
    }

    public function assignInstructor(AssignInstructorCommand $command): CourseInstructorId
    {
        $courseId = Identifiers::courseId($command->courseId);
        $course = $this->courses->findById($courseId) ?? throw CourseNotFoundException::forId($command->courseId);

        $this->policy->requireAdmin($command->actorUserId, $course);

        $instructorId = CourseInstructorId::fromString($this->uuid->generate());
        $effectiveFrom = $this->parseMoment($command->effectiveFrom, 'effectiveFrom');
        $effectiveUntil = null === $command->effectiveUntil ? null : $this->parseMoment($command->effectiveUntil, 'effectiveUntil');

        try {
            $instructor = CourseInstructor::assign(
                $instructorId,
                $courseId,
                $this->userId($command->instructorUserId, 'instructorUserId'),
                $this->userId($command->actorUserId, 'actorUserId'),
                $this->clock->now(),
                $effectiveFrom,
                $effectiveUntil,
            );
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withErrors(['effectiveUntil' => [$exception->getMessage()]]);
        }

        $this->transactions->transactional(function () use ($command, $course, $courseId, $instructor, $instructorId, $effectiveFrom, $effectiveUntil): void {
            $this->instructors->save($instructor);

            $this->audit->record(
                'course.instructor_assigned',
                $command->actorUserId,
                $course->organisationId()->value(),
                'course_instructor',
                $instructorId->value(),
                [
                    'course_id' => $courseId->value(),
                    'instructor_user_id' => $instructor->userId()->value(),
                    'effective_from' => $effectiveFrom->format(\DATE_ATOM),
                    'effective_until' => $effectiveUntil?->format(\DATE_ATOM),
                ],
            );
        });

        return $instructorId;
    }

    /**
     * @return list<CourseInstructor>
     */
    public function instructorsForCourse(string $courseId): array
    {
        return $this->instructors->listByCourse(CourseId::fromString($courseId));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function instructorCandidates(bool $isPlatformAdmin): array
    {
        return $isPlatformAdmin ? $this->userSearch->search('', 50) : [];
    }

    private function editableVersion(Course $course): ?CourseVersion
    {
        $draft = $this->versions->findDraftByCourse($course->id());

        if (null !== $draft) {
            return $draft;
        }

        $publishedId = $course->currentPublishedVersionId();

        if (null !== $publishedId) {
            $published = $this->versions->findById(CourseVersionId::fromString($publishedId));

            if (null !== $published) {
                return $published;
            }
        }

        return $this->versionResolver->latest($course->id());
    }

    /**
     * @return array{
     *     id: string,
     *     versionNumber: int,
     *     title: string,
     *     description: null|string,
     *     status: string,
     *     modules: list<array{
     *         id: string,
     *         title: string,
     *         description: null|string,
     *         position: int,
     *         isRequired: bool,
     *         lessons: list<array{
     *             id: string,
     *             title: string,
     *             position: int,
     *             content: null|array{html: string, metadata: array<string, mixed>}
     *         }>
     *     }>
     * }
     */
    private function versionPayload(CourseVersion $version): array
    {
        return [
            'id' => $version->id()->value(),
            'versionNumber' => $version->versionNumber(),
            'title' => $version->title(),
            'description' => $version->description(),
            'status' => $version->status()->value,
            'modules' => array_map(
                fn (CourseModule $module): array => [
                    'id' => $module->id()->value(),
                    'title' => $module->title(),
                    'description' => $module->description(),
                    'position' => $module->position(),
                    'isRequired' => $module->isRequired(),
                    'lessons' => array_map(
                        fn (Lesson $lesson): array => [
                            'id' => $lesson->id()->value(),
                            'title' => $lesson->title(),
                            'position' => $lesson->position(),
                            'content' => $this->contentPayload($lesson),
                        ],
                        $this->lessons->listByModule($module->id()),
                    ),
                ],
                $this->modules->listByVersion($version->id()),
            ),
        ];
    }

    /**
     * @return null|array{html: string, metadata: array<string, mixed>}
     */
    private function contentPayload(Lesson $lesson): ?array
    {
        $content = $this->contents->findByLesson($lesson->id());

        if (null === $content) {
            return null;
        }

        return ['html' => $content->contentHtml(), 'metadata' => $content->metadata()];
    }

    private function organisationId(string $value): OrganisationIdReference
    {
        try {
            return OrganisationIdReference::fromString($value);
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withErrors(['organisationId' => [$exception->getMessage()]]);
        }
    }

    private function userId(string $value, string $field = 'actorUserId'): UserIdReference
    {
        try {
            return UserIdReference::fromString($value);
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withErrors([$field => [$exception->getMessage()]]);
        }
    }

    private function nullableDescription(string $description): ?string
    {
        $description = trim($description);

        return '' === $description ? null : $description;
    }

    private function visibility(string $value): CourseVisibility
    {
        try {
            return CourseVisibility::from($value);
        } catch (\ValueError) {
            throw ValidationException::withErrors(['visibility' => [sprintf('Unknown course visibility "%s".', $value)]]);
        }
    }

    private function moduleInDraft(string $moduleId, CourseVersionId $versionId): CourseModule
    {
        $module = $this->modules->findById(Identifiers::moduleId($moduleId))
            ?? throw CourseModuleNotFoundException::forId($moduleId);

        if (!$module->courseVersionId()->equals($versionId)) {
            throw CourseModuleNotFoundException::forId($moduleId);
        }

        return $module;
    }

    private function compactModulePositions(CourseVersionId $versionId, \DateTimeImmutable $now): void
    {
        foreach ($this->modules->listByVersion($versionId) as $index => $module) {
            if ($module->position() === $index) {
                continue;
            }

            $module->changePosition($index, $now);
            $this->modules->save($module);
        }
    }

    private function compactLessonPositions(CourseModuleId $moduleId, \DateTimeImmutable $now): void
    {
        foreach ($this->lessons->listByModule($moduleId) as $index => $lesson) {
            if ($lesson->position() === $index) {
                continue;
            }

            $lesson->changePosition($index, $now);
            $this->lessons->save($lesson);
        }
    }

    /**
     * @param list<CourseModule>   $stored
     * @param list<CourseModuleId> $requested
     */
    private function assertExactModuleSet(array $stored, array $requested): void
    {
        $storedIds = array_map(static fn (CourseModule $module): string => $module->id()->value(), $stored);
        $requestedIds = array_map(static fn (CourseModuleId $id): string => $id->value(), $requested);

        $expected = $storedIds;
        sort($expected);
        $actual = $requestedIds;
        sort($actual);

        if ($expected !== $actual || \count($requestedIds) !== \count(array_unique($requestedIds))) {
            throw ValidationException::withErrors([
                'moduleIds' => ['The reorder list must contain exactly the current modules of the draft version.'],
            ]);
        }
    }

    /**
     * @param list<Lesson>   $stored
     * @param list<LessonId> $requested
     */
    private function assertExactLessonSet(array $stored, array $requested): void
    {
        $storedIds = array_map(static fn (Lesson $lesson): string => $lesson->id()->value(), $stored);
        $requestedIds = array_map(static fn (LessonId $id): string => $id->value(), $requested);

        $expected = $storedIds;
        sort($expected);
        $actual = $requestedIds;
        sort($actual);

        if ($expected !== $actual || \count($requestedIds) !== \count(array_unique($requestedIds))) {
            throw ValidationException::withErrors([
                'lessonIds' => ['The reorder list must contain exactly the current lessons of the module.'],
            ]);
        }
    }

    private function parseMoment(string $value, string $field): \DateTimeImmutable
    {
        try {
            return new \DateTimeImmutable($value);
        } catch (\Exception) {
            throw ValidationException::withErrors([$field => [sprintf('Invalid date "%s".', $value)]]);
        }
    }

    private function lessonBelongsToVersion(Lesson $lesson, string $versionId): bool
    {
        $module = $this->modules->findById($lesson->courseModuleId());

        return null !== $module && $module->courseVersionId()->value() === $versionId;
    }
}
