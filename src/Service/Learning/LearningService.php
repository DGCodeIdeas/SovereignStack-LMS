<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Learning;

use SovereignStack\Lms\Enrollment\Application\Command\CompleteEnrollmentCommand;
use SovereignStack\Lms\Enrollment\Application\Command\RecordLessonProgressCommand;
use SovereignStack\Lms\Enrollment\Application\Contract\CompletionErrorsInterface;
use SovereignStack\Lms\Enrollment\Application\Contract\EnrollmentCourseContentInterface;
use SovereignStack\Lms\Enrollment\Application\Contract\LearningProgressInterface;
use SovereignStack\Lms\Enrollment\Application\Contract\LessonProgressRecorderInterface;
use SovereignStack\Lms\Enrollment\Application\Contract\ProgressStatusInterface;
use SovereignStack\Lms\Enrollment\Application\Security\EnrollmentAccessPolicy;
use SovereignStack\Lms\Enrollment\Application\Support\Identifiers;
use SovereignStack\Lms\Model\Enrollment\Entity\CourseCompletion;
use SovereignStack\Lms\Model\Enrollment\Enum\EnrollmentStatus;
use SovereignStack\Lms\Model\Enrollment\Exception\EnrollmentNotFoundException;
use SovereignStack\Lms\Model\Enrollment\ValueObject\CourseCompletionId;
use SovereignStack\Lms\Model\Shared\ValueObject\UserIdReference;
use SovereignStack\Lms\Repository\Enrollment\CourseCompletionRepositoryInterface;
use SovereignStack\Lms\Repository\Enrollment\EnrollmentRepositoryInterface;
use SovereignStack\Lms\Shared\Application\Exception\ConflictException;
use SovereignStack\Lms\Support\Audit\AuditLoggerInterface;
use SovereignStack\Lms\Support\Clock\ClockInterface;
use SovereignStack\Lms\Support\Database\TransactionManagerInterface;
use SovereignStack\Lms\Support\Identifier\UuidGeneratorInterface;
use SovereignStack\Lms\Support\Outbox\OutboxWriterInterface;

final readonly class LearningService
{
    private const MAX_ATTEMPTS = 3;
    private const RETRY_DELAYS = [10, 50, 100];

    public function __construct(
        private EnrollmentAccessPolicy $policy,
        private EnrollmentCourseContentInterface $content,
        private LessonProgressRecorderInterface $recorder,
        private ProgressStatusInterface $progress,
        private CompletionErrorsInterface $completionErrors,
        private LearningProgressInterface $learningProgress,
        private EnrollmentRepositoryInterface $enrollments,
        private CourseCompletionRepositoryInterface $completions,
        private AuditLoggerInterface $audit,
        private OutboxWriterInterface $outbox,
        private TransactionManagerInterface $transactions,
        private UuidGeneratorInterface $uuid,
        private ClockInterface $clock,
    ) {}

    public function recordLessonProgress(RecordLessonProgressCommand $command): void
    {
        $enrollmentId = Identifiers::enrollmentId($command->enrollmentId);
        $target = $this->progress->parse($command->status);

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; ++$attempt) {
            try {
                $this->transactions->transactional(function () use ($command, $enrollmentId, $target): void {
                    $enrollment = $this->enrollments->findForUpdate($enrollmentId)
                        ?? throw EnrollmentNotFoundException::forId($command->enrollmentId);

                    $enrollment->assertActive();
                    $this->policy->requireSelfOrManager($command->actorUserId, $enrollment);

                    $moduleId = $this->content->moduleIdForLesson($command->lessonId, $enrollment->courseVersionId());

                    if (null === $moduleId) {
                        throw $this->content->lessonNotFound($command->lessonId);
                    }

                    $this->recorder->recordLessonProgress(
                        $command->actorUserId,
                        $enrollmentId->value(),
                        $command->lessonId,
                        $target,
                        $enrollment->organisationId()->value(),
                        $moduleId,
                        $this->content->lessonIdsForModule($enrollment->courseVersionId(), $moduleId),
                        $this->clock->now(),
                    );
                });

                return;
            } catch (ConflictException $exception) {
                if (self::MAX_ATTEMPTS === $attempt) {
                    throw $exception;
                }

                usleep(self::RETRY_DELAYS[$attempt - 1] * 1000);
            }
        }
    }

    public function completeEnrollment(CompleteEnrollmentCommand $command): CourseCompletionId
    {
        $enrollmentId = Identifiers::enrollmentId($command->enrollmentId);

        return $this->transactions->transactional(function () use ($command, $enrollmentId): CourseCompletionId {
            $enrollment = $this->enrollments->findForUpdate($enrollmentId)
                ?? throw EnrollmentNotFoundException::forId($command->enrollmentId);

            $this->policy->requireSelfOrAdmin($command->actorUserId, $enrollment);

            $existing = $this->completions->findByEnrollment($enrollmentId->value());

            if (EnrollmentStatus::COMPLETED === $enrollment->status() && null !== $existing) {
                return $existing->id();
            }

            $enrollment->assertActive();

            $required = $this->content->requiredModules($enrollment->courseVersionId());

            if ([] === $required) {
                throw $this->completionErrors->emptyCourse($enrollment->courseVersionId());
            }

            $incomplete = $this->learningProgress->incompleteRequiredModuleIds(
                $enrollmentId->value(),
                $enrollment->courseVersionId(),
            );

            if ([] !== $incomplete) {
                throw $this->completionErrors->incompleteModules($incomplete);
            }

            if (null !== $existing) {
                return $existing->id();
            }

            $now = $this->clock->now();
            $completion = CourseCompletion::record(
                CourseCompletionId::fromString($this->uuid->generate()),
                $enrollmentId->value(),
                UserIdReference::fromString($enrollment->learnerUserId()->value()),
                $enrollment->courseId(),
                $enrollment->courseVersionId(),
                $now,
            );

            $this->completions->save($completion);
            $enrollment->complete($now);
            $this->enrollments->save($enrollment);

            $this->audit->record(
                'enrollment.completed',
                $command->actorUserId,
                $enrollment->organisationId()->value(),
                'enrollment',
                $enrollment->id()->value(),
                [
                    'learner_user_id' => $enrollment->learnerUserId()->value(),
                    'course_id' => $enrollment->courseId(),
                    'course_version_id' => $enrollment->courseVersionId(),
                    'completion_id' => $completion->id()->value(),
                ],
            );

            $this->outbox->write(
                'EnrollmentCompleted',
                'enrollment',
                $enrollment->id()->value(),
                $enrollment->organisationId()->value(),
                [
                    'enrollment_id' => $enrollment->id()->value(),
                    'learner_user_id' => $enrollment->learnerUserId()->value(),
                    'course_id' => $enrollment->courseId(),
                    'course_version_id' => $enrollment->courseVersionId(),
                    'completion_id' => $completion->id()->value(),
                ],
            );

            return $completion->id();
        });
    }
}
