<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Course\Application\Handler;

use SovereignStack\Lms\Course\Application\Command\RemoveLessonCommand;
use SovereignStack\Lms\Course\Application\Security\CourseAccessPolicy;
use SovereignStack\Lms\Course\Application\Support\CourseVersionResolver;
use SovereignStack\Lms\Course\Application\Support\Identifiers;
use SovereignStack\Lms\Model\Course\Entity\CourseModule;
use SovereignStack\Lms\Model\Course\Exception\CourseModuleNotFoundException;
use SovereignStack\Lms\Model\Course\Exception\CourseNotFoundException;
use SovereignStack\Lms\Model\Course\Exception\LessonNotFoundException;
use SovereignStack\Lms\Model\Course\ValueObject\CourseModuleId;
use SovereignStack\Lms\Model\Course\ValueObject\CourseVersionId;
use SovereignStack\Lms\Repository\Course\CourseModuleRepositoryInterface;
use SovereignStack\Lms\Repository\Course\CourseRepositoryInterface;
use SovereignStack\Lms\Repository\Course\LessonRepositoryInterface;
use SovereignStack\Lms\Support\Audit\AuditLoggerInterface;
use SovereignStack\Lms\Support\Clock\ClockInterface;
use SovereignStack\Lms\Support\Database\TransactionManagerInterface;

final readonly class RemoveLessonHandler
{
    public function __construct(
        private CourseAccessPolicy $policy,
        private CourseVersionResolver $versionResolver,
        private CourseRepositoryInterface $courses,
        private CourseModuleRepositoryInterface $modules,
        private LessonRepositoryInterface $lessons,
        private AuditLoggerInterface $audit,
        private TransactionManagerInterface $transactions,
        private ClockInterface $clock,
    ) {}

    public function __invoke(RemoveLessonCommand $command): void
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
            $this->compactPositions($module->id(), $now);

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

    private function moduleInDraft(string $moduleId, CourseVersionId $versionId): CourseModule
    {
        $module = $this->modules->findById(Identifiers::moduleId($moduleId))
            ?? throw CourseModuleNotFoundException::forId($moduleId);

        if (!$module->courseVersionId()->equals($versionId)) {
            throw CourseModuleNotFoundException::forId($moduleId);
        }

        return $module;
    }

    private function compactPositions(CourseModuleId $moduleId, \DateTimeImmutable $now): void
    {
        foreach ($this->lessons->listByModule($moduleId) as $index => $lesson) {
            if ($lesson->position() === $index) {
                continue;
            }

            $lesson->changePosition($index, $now);
            $this->lessons->save($lesson);
        }
    }
}
