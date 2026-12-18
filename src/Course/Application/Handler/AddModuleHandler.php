<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Course\Application\Handler;

use SovereignStack\Lms\Course\Application\Command\AddModuleCommand;
use SovereignStack\Lms\Course\Application\Security\CourseAccessPolicy;
use SovereignStack\Lms\Course\Application\Support\CourseVersionResolver;
use SovereignStack\Lms\Course\Application\Support\Identifiers;
use SovereignStack\Lms\Model\Course\Entity\CourseModule;
use SovereignStack\Lms\Model\Course\Exception\CourseNotFoundException;
use SovereignStack\Lms\Model\Course\Exception\InvalidCourseContentException;
use SovereignStack\Lms\Model\Course\ValueObject\CourseModuleId;
use SovereignStack\Lms\Repository\Course\CourseModuleRepositoryInterface;
use SovereignStack\Lms\Repository\Course\CourseRepositoryInterface;
use SovereignStack\Lms\Shared\Application\Exception\ValidationException;
use SovereignStack\Lms\Support\Audit\AuditLoggerInterface;
use SovereignStack\Lms\Support\Clock\ClockInterface;
use SovereignStack\Lms\Support\Database\TransactionManagerInterface;
use SovereignStack\Lms\Support\Identifier\UuidGeneratorInterface;

final readonly class AddModuleHandler
{
    public function __construct(
        private CourseAccessPolicy $policy,
        private CourseVersionResolver $versionResolver,
        private CourseRepositoryInterface $courses,
        private CourseModuleRepositoryInterface $modules,
        private AuditLoggerInterface $audit,
        private UuidGeneratorInterface $uuid,
        private ClockInterface $clock,
        private TransactionManagerInterface $transactions,
    ) {}

    public function __invoke(AddModuleCommand $command): CourseModuleId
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

    private function nullableDescription(string $description): ?string
    {
        $description = trim($description);

        return '' === $description ? null : $description;
    }
}
