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
use SovereignStack\Lms\Course\Application\Contract\UserOrganisationsInterface;
use SovereignStack\Lms\Course\Application\Contract\UserSearchInterface;
use SovereignStack\Lms\Course\Application\Handler\AddLessonHandler;
use SovereignStack\Lms\Course\Application\Handler\AddModuleHandler;
use SovereignStack\Lms\Course\Application\Handler\AssignInstructorHandler;
use SovereignStack\Lms\Course\Application\Handler\CreateCourseHandler;
use SovereignStack\Lms\Course\Application\Handler\GetCourseHandler;
use SovereignStack\Lms\Course\Application\Handler\ListCoursesHandler;
use SovereignStack\Lms\Course\Application\Handler\RemoveLessonHandler;
use SovereignStack\Lms\Course\Application\Handler\RemoveModuleHandler;
use SovereignStack\Lms\Course\Application\Handler\ReorderLessonsHandler;
use SovereignStack\Lms\Course\Application\Handler\ReorderModulesHandler;
use SovereignStack\Lms\Course\Application\Handler\SaveLessonContentHandler;
use SovereignStack\Lms\Course\Application\Handler\UpdateCourseHandler;
use SovereignStack\Lms\Course\Application\Query\GetCourseQuery;
use SovereignStack\Lms\Course\Application\Query\ListCoursesQuery;
use SovereignStack\Lms\Model\Course\Entity\CourseInstructor;
use SovereignStack\Lms\Model\Course\ValueObject\CourseId;
use SovereignStack\Lms\Model\Course\ValueObject\CourseInstructorId;
use SovereignStack\Lms\Model\Course\ValueObject\CourseModuleId;
use SovereignStack\Lms\Model\Course\ValueObject\LessonId;
use SovereignStack\Lms\Repository\Course\CourseInstructorRepositoryInterface;
use SovereignStack\Lms\Shared\Application\Exception\ForbiddenException;
use SovereignStack\Lms\Shared\Application\Exception\NotFoundException;

final readonly class CourseAuthoringService
{
    public function __construct(
        private UserOrganisationsInterface $organisations,
        private ListCoursesHandler $listCourses,
        private GetCourseHandler $getCourse,
        private CreateCourseHandler $createCourse,
        private UpdateCourseHandler $updateCourse,
        private AddModuleHandler $addModule,
        private RemoveModuleHandler $removeModule,
        private ReorderModulesHandler $reorderModules,
        private AddLessonHandler $addLesson,
        private RemoveLessonHandler $removeLesson,
        private ReorderLessonsHandler $reorderLessons,
        private SaveLessonContentHandler $saveLessonContent,
        private AssignInstructorHandler $assignInstructor,
        private CourseInstructorRepositoryInterface $instructors,
        private UserSearchInterface $userSearch,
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
                $courses = ($this->listCourses)(new ListCoursesQuery($actorId, $organisation['id']));
            } catch (ForbiddenException) {
                continue;
            }

            foreach ($courses as $course) {
                if (isset($byId[$course['id']])) {
                    continue;
                }

                try {
                    $detail = ($this->getCourse)(new GetCourseQuery($actorId, $course['id']));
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
        return ($this->getCourse)(new GetCourseQuery($actorId, $courseId));
    }

    public function create(CreateCourseCommand $command): CourseId
    {
        return ($this->createCourse)($command);
    }

    public function update(UpdateCourseCommand $command): void
    {
        ($this->updateCourse)($command);
    }

    public function addModule(AddModuleCommand $command): CourseModuleId
    {
        return ($this->addModule)($command);
    }

    public function removeModule(RemoveModuleCommand $command): void
    {
        ($this->removeModule)($command);
    }

    /**
     * @return list<string>
     */
    public function reorderModules(ReorderModulesCommand $command): array
    {
        return ($this->reorderModules)($command);
    }

    public function addLesson(AddLessonCommand $command): LessonId
    {
        return ($this->addLesson)($command);
    }

    public function removeLesson(RemoveLessonCommand $command): void
    {
        ($this->removeLesson)($command);
    }

    /**
     * @return list<string>
     */
    public function reorderLessons(ReorderLessonsCommand $command): array
    {
        return ($this->reorderLessons)($command);
    }

    public function saveLessonContent(SaveLessonContentCommand $command): void
    {
        ($this->saveLessonContent)($command);
    }

    public function assignInstructor(AssignInstructorCommand $command): CourseInstructorId
    {
        return ($this->assignInstructor)($command);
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
}
