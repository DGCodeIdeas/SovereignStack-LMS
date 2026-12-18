<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Course;

use SovereignStack\Lms\Course\Application\Command\ArchiveCourseCommand;
use SovereignStack\Lms\Course\Application\Command\CreateDraftVersionCommand;
use SovereignStack\Lms\Course\Application\Command\PublishCourseCommand;
use SovereignStack\Lms\Course\Application\Command\RejectReviewCommand;
use SovereignStack\Lms\Course\Application\Command\SubmitForReviewCommand;
use SovereignStack\Lms\Course\Application\Security\CourseAccessPolicy;
use SovereignStack\Lms\Course\Application\Support\CourseVersionResolver;
use SovereignStack\Lms\Course\Application\Support\Identifiers;
use SovereignStack\Lms\Model\Course\Entity\CourseModule;
use SovereignStack\Lms\Model\Course\Entity\CourseVersion;
use SovereignStack\Lms\Model\Course\Entity\Lesson;
use SovereignStack\Lms\Model\Course\Enum\CourseVersionStatus;
use SovereignStack\Lms\Model\Course\Exception\CourseNotFoundException;
use SovereignStack\Lms\Model\Course\Exception\CourseVersionNotFoundException;
use SovereignStack\Lms\Model\Course\ValueObject\CourseVersionId;
use SovereignStack\Lms\Model\Shared\ValueObject\UserIdReference;
use SovereignStack\Lms\Repository\Course\CourseModuleRepositoryInterface;
use SovereignStack\Lms\Repository\Course\CourseRepositoryInterface;
use SovereignStack\Lms\Repository\Course\CourseVersionRepositoryInterface;
use SovereignStack\Lms\Repository\Course\LessonContentRepositoryInterface;
use SovereignStack\Lms\Repository\Course\LessonRepositoryInterface;
use SovereignStack\Lms\Shared\Application\Exception\ConflictException;
use SovereignStack\Lms\Shared\Application\Exception\ValidationException;
use SovereignStack\Lms\Support\Audit\AuditLoggerInterface;
use SovereignStack\Lms\Support\Clock\ClockInterface;
use SovereignStack\Lms\Support\Database\TransactionManagerInterface;
use SovereignStack\Lms\Support\Identifier\UuidGeneratorInterface;

final readonly class CoursePublishingService
{
    public function __construct(
        private CourseAccessPolicy $policy,
        private CourseVersionResolver $versionResolver,
        private CourseRepositoryInterface $courses,
        private CourseVersionRepositoryInterface $versions,
        private CourseModuleRepositoryInterface $modules,
        private LessonRepositoryInterface $lessons,
        private LessonContentRepositoryInterface $contents,
        private AuditLoggerInterface $audit,
        private TransactionManagerInterface $transactions,
        private ClockInterface $clock,
        private UuidGeneratorInterface $uuid,
    ) {}

    public function submitForReview(SubmitForReviewCommand $command): void
    {
        $courseId = Identifiers::courseId($command->courseId);
        $course = $this->courses->findById($courseId) ?? throw CourseNotFoundException::forId($command->courseId);

        $this->policy->requireEdit($command->actorUserId, $course);

        $version = $this->versionResolver->requireDraft($courseId);
        $modules = $this->modules->listByVersion($version->id());

        if ([] === $modules) {
            throw ValidationException::withErrors([
                'modules' => ['A course needs at least one module before it can be submitted for review.'],
            ]);
        }

        $this->assertModuleTitles($modules);

        $this->transactions->transactional(function () use ($command, $course, $courseId, $version): void {
            $version->submitForReview();
            $this->versions->save($version);

            $this->audit->record(
                'course.submitted_for_review',
                $command->actorUserId,
                $course->organisationId()->value(),
                'course',
                $courseId->value(),
                ['version_id' => $version->id()->value(), 'version_number' => $version->versionNumber()],
            );
        });
    }

    public function rejectReview(RejectReviewCommand $command): void
    {
        $courseId = Identifiers::courseId($command->courseId);
        $course = $this->courses->findById($courseId) ?? throw CourseNotFoundException::forId($command->courseId);

        $this->policy->requireAdmin($command->actorUserId, $course);

        $version = $this->versionResolver->latest($courseId) ?? throw CourseVersionNotFoundException::draftNotFound($command->courseId);

        $this->transactions->transactional(function () use ($command, $course, $courseId, $version): void {
            $version->rejectFromReview();
            $this->versions->save($version);

            $this->audit->record(
                'course.rejected_from_review',
                $command->actorUserId,
                $course->organisationId()->value(),
                'course',
                $courseId->value(),
                ['version_id' => $version->id()->value(), 'version_number' => $version->versionNumber()],
            );
        });
    }

    public function publish(PublishCourseCommand $command): void
    {
        $courseId = Identifiers::courseId($command->courseId);
        $course = $this->courses->findById($courseId) ?? throw CourseNotFoundException::forId($command->courseId);

        $this->policy->requireAdmin($command->actorUserId, $course);

        $this->transactions->transactional(function () use ($command, $course, $courseId): void {
            $version = $this->versions->findLatestForUpdate($courseId)
                ?? throw CourseVersionNotFoundException::draftNotFound($command->courseId);

            $this->assertRequiredContent($version->id());

            $now = $this->clock->now();
            $version->publish($now);
            $this->versions->save($version);
            $course->publishVersion($version->id()->value(), $now);
            $this->courses->updatePublishedVersion($course);

            $this->audit->record(
                'course.published',
                $command->actorUserId,
                $course->organisationId()->value(),
                'course',
                $courseId->value(),
                [
                    'version_id' => $version->id()->value(),
                    'version_number' => $version->versionNumber(),
                ],
            );
        });
    }

    public function archive(ArchiveCourseCommand $command): void
    {
        $courseId = Identifiers::courseId($command->courseId);
        $course = $this->courses->findById($courseId) ?? throw CourseNotFoundException::forId($command->courseId);

        $this->policy->requireAdmin($command->actorUserId, $course);

        $publishedVersionId = $course->currentPublishedVersionId()
            ?? throw CourseVersionNotFoundException::publishedNotFound($courseId->value());

        $version = $this->versions->findById(CourseVersionId::fromString($publishedVersionId))
            ?? throw CourseVersionNotFoundException::forId($publishedVersionId);

        $version->archive();
        $now = $this->clock->now();

        $this->transactions->transactional(function () use ($command, $course, $courseId, $version, $now): void {
            $this->versions->save($version);
            $course->clearPublishedVersion($now);
            $this->courses->clearPublishedVersion($course);

            $this->audit->record(
                'course.archived',
                $command->actorUserId,
                $course->organisationId()->value(),
                'course',
                $courseId->value(),
                ['version_id' => $version->id()->value(), 'version_number' => $version->versionNumber()],
            );
        });
    }

    public function createDraftVersion(CreateDraftVersionCommand $command): CourseVersionId
    {
        $courseId = Identifiers::courseId($command->courseId);
        $course = $this->courses->findById($courseId) ?? throw CourseNotFoundException::forId($command->courseId);

        $this->policy->requireEdit($command->actorUserId, $course);

        $existing = $this->versions->listByCourse($courseId);

        foreach ($existing as $version) {
            if (CourseVersionStatus::DRAFT === $version->status()) {
                throw new ConflictException('A draft version already exists for this course.');
            }
        }

        $latest = [] === $existing ? null : $existing[\count($existing) - 1];

        if (null === $latest || !\in_array($latest->status(), [CourseVersionStatus::PUBLISHED, CourseVersionStatus::ARCHIVED], true)) {
            throw new ConflictException('A new draft version requires a published or archived course version.');
        }

        $version = CourseVersion::createDraft(
            CourseVersionId::fromString($this->uuid->generate()),
            $courseId,
            $this->versions->nextVersionNumber($courseId),
            $latest->title(),
            $latest->description(),
            UserIdReference::fromString($command->actorUserId),
            $this->clock->now(),
        );

        $this->transactions->transactional(function () use ($command, $course, $courseId, $version): void {
            $this->versions->save($version);

            $this->audit->record(
                'course.draft_version_created',
                $command->actorUserId,
                $course->organisationId()->value(),
                'course',
                $courseId->value(),
                ['version_id' => $version->id()->value(), 'version_number' => $version->versionNumber()],
            );
        });

        return $version->id();
    }

    /**
     * @param list<CourseModule> $modules
     */
    private function assertModuleTitles(array $modules): void
    {
        foreach ($modules as $module) {
            if ('' === trim($module->title())) {
                throw ValidationException::withErrors([
                    'modules' => [sprintf('Module "%s" must have a title.', $module->id()->value())],
                ]);
            }
        }
    }

    private function assertRequiredContent(CourseVersionId $versionId): void
    {
        $errors = [];

        foreach ($this->modules->listByVersion($versionId) as $module) {
            if (!$module->isRequired()) {
                continue;
            }

            if (!$this->moduleHasContent($module)) {
                $errors[] = sprintf('Required module "%s" must have at least one lesson with content.', $module->id()->value());
            }
        }

        if ([] !== $errors) {
            throw ValidationException::withErrors(['modules' => $errors]);
        }
    }

    private function moduleHasContent(CourseModule $module): bool
    {
        foreach ($this->lessons->listByModule($module->id()) as $lesson) {
            if ($this->lessonHasContent($lesson)) {
                return true;
            }
        }

        return false;
    }

    private function lessonHasContent(Lesson $lesson): bool
    {
        $content = $this->contents->findByLesson($lesson->id());

        return null !== $content && '' !== trim($content->contentHtml());
    }
}
