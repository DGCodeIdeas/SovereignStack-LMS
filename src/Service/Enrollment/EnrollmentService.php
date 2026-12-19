<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Enrollment;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use SovereignStack\Lms\Enrollment\Application\Command\CancelEnrollmentCommand;
use SovereignStack\Lms\Enrollment\Application\Command\EnrollCommand;
use SovereignStack\Lms\Enrollment\Application\Contract\EnrollmentCourseContentInterface;
use SovereignStack\Lms\Enrollment\Application\Contract\LearningProgressInterface;
use SovereignStack\Lms\Enrollment\Application\Contract\MembershipInterface;
use SovereignStack\Lms\Enrollment\Application\Query\GetEnrollmentQuery;
use SovereignStack\Lms\Enrollment\Application\Query\ListEnrollmentsQuery;
use SovereignStack\Lms\Enrollment\Application\Security\EnrollmentAccessPolicy;
use SovereignStack\Lms\Enrollment\Application\Support\Identifiers;
use SovereignStack\Lms\Model\Enrollment\Entity\Enrollment;
use SovereignStack\Lms\Model\Enrollment\Exception\AlreadyEnrolledException;
use SovereignStack\Lms\Model\Enrollment\Exception\CourseNotPublishedException;
use SovereignStack\Lms\Model\Enrollment\Exception\EnrollmentNotFoundException;
use SovereignStack\Lms\Model\Enrollment\ValueObject\EnrollmentId;
use SovereignStack\Lms\Model\Shared\ValueObject\OrganisationIdReference;
use SovereignStack\Lms\Model\Shared\ValueObject\UserIdReference;
use SovereignStack\Lms\Repository\Enrollment\CourseCompletionRepositoryInterface;
use SovereignStack\Lms\Repository\Enrollment\EnrollmentRepositoryInterface;
use SovereignStack\Lms\Shared\Application\Exception\ForbiddenException;
use SovereignStack\Lms\Support\Audit\AuditLoggerInterface;
use SovereignStack\Lms\Support\Clock\ClockInterface;
use SovereignStack\Lms\Support\Database\TransactionManagerInterface;
use SovereignStack\Lms\Support\Identifier\UuidGeneratorInterface;
use SovereignStack\Lms\Support\Outbox\OutboxWriterInterface;

final readonly class EnrollmentService
{
    public function __construct(
        private EnrollmentAccessPolicy $policy,
        private EnrollmentCourseContentInterface $content,
        private MembershipInterface $memberships,
        private EnrollmentRepositoryInterface $enrollments,
        private CourseCompletionRepositoryInterface $completions,
        private LearningProgressInterface $learningProgress,
        private AuditLoggerInterface $audit,
        private OutboxWriterInterface $outbox,
        private TransactionManagerInterface $transactions,
        private UuidGeneratorInterface $uuid,
        private ClockInterface $clock,
    ) {}

    public function enrol(EnrollCommand $command): EnrollmentId
    {
        $version = $this->content->publishedVersionForCourse($command->courseId);

        if (null === $version) {
            throw CourseNotPublishedException::forCourse($command->courseId);
        }

        $this->policy->requireCreate($command->actorUserId, $command->learnerUserId, $version->organisationId);

        $actorIsAdmin = $this->policy->isAdmin($command->actorUserId, $version->organisationId);
        $actorIsManager = $this->policy->isManager($command->actorUserId, $version->organisationId);
        $visibility = $version->visibility;

        if ('restricted' === $visibility && !$actorIsManager) {
            throw new ForbiddenException('Only staff can enroll in this restricted course.');
        }

        if ('archived' === $visibility) {
            throw CourseNotPublishedException::forCourse($command->courseId);
        }

        if ('public' !== $visibility
            && !$actorIsAdmin
            && !$this->memberships->isActiveMember($command->learnerUserId, $version->organisationId)) {
            throw new ForbiddenException('The learner must be an active member of the organisation to enroll.');
        }

        $now = $this->clock->now();
        $enrollment = Enrollment::create(
            EnrollmentId::fromString($this->uuid->generate()),
            OrganisationIdReference::fromString($version->organisationId),
            UserIdReference::fromString($command->learnerUserId),
            $version->courseId,
            $version->versionId,
            $now,
        );

        try {
            $this->transactions->transactional(function () use ($enrollment, $version): void {
                $this->enrollments->save($enrollment);
                $this->audit->record(
                    'enrollment.created',
                    $enrollment->learnerUserId()->value(),
                    $version->organisationId,
                    'enrollment',
                    $enrollment->id()->value(),
                    [
                        'learner_user_id' => $enrollment->learnerUserId()->value(),
                        'course_id' => $enrollment->courseId(),
                        'course_version_id' => $enrollment->courseVersionId(),
                    ],
                );
                $this->outbox->write(
                    'EnrollmentCreated',
                    'enrollment',
                    $enrollment->id()->value(),
                    $version->organisationId,
                    [
                        'enrollment_id' => $enrollment->id()->value(),
                        'learner_user_id' => $enrollment->learnerUserId()->value(),
                        'course_id' => $enrollment->courseId(),
                        'course_version_id' => $enrollment->courseVersionId(),
                    ],
                );
            });
        } catch (UniqueConstraintViolationException) {
            throw AlreadyEnrolledException::forLearnerAndCourse($command->learnerUserId, $version->courseId);
        }

        return $enrollment->id();
    }

    public function cancel(CancelEnrollmentCommand $command): void
    {
        $enrollmentId = Identifiers::enrollmentId($command->enrollmentId);
        $now = $this->clock->now();

        $this->transactions->transactional(function () use ($command, $enrollmentId, $now): void {
            $enrollment = $this->enrollments->findForUpdate($enrollmentId)
                ?? throw EnrollmentNotFoundException::forId($command->enrollmentId);

            $this->policy->requireSelfOrManager($command->actorUserId, $enrollment);

            $enrollment->cancel($now);
            $this->enrollments->save($enrollment);

            $this->audit->record(
                'enrollment.cancelled',
                $command->actorUserId,
                $enrollment->organisationId()->value(),
                'enrollment',
                $enrollment->id()->value(),
                [
                    'learner_user_id' => $enrollment->learnerUserId()->value(),
                    'course_id' => $enrollment->courseId(),
                ],
            );

            $this->outbox->write(
                'EnrollmentCancelled',
                'enrollment',
                $enrollment->id()->value(),
                $enrollment->organisationId()->value(),
                [
                    'enrollment_id' => $enrollment->id()->value(),
                    'learner_user_id' => $enrollment->learnerUserId()->value(),
                    'course_id' => $enrollment->courseId(),
                    'cancelled_at' => $now->format(\DATE_ATOM),
                ],
            );
        });
    }

    /**
     * @return array{
     *     id: string,
     *     organisationId: string,
     *     learnerUserId: string,
     *     courseId: string,
     *     courseVersionId: string,
     *     status: string,
     *     enrolledAt: string,
     *     completedAt: null|string,
     *     cancelledAt: null|string,
     *     lessonProgress: list<array{
     *         lessonId: string,
     *         status: string,
     *         startedAt: null|string,
     *         completedAt: null|string,
     *         updatedAt: string
     *     }>,
     *     moduleProgress: list<array{
     *         courseModuleId: string,
     *         status: string,
     *         startedAt: null|string,
     *         completedAt: null|string,
     *         updatedAt: string
     *     }>,
     *     completion: null|array{id: string, completedAt: string}
     * }
     */
    public function getEnrollment(GetEnrollmentQuery $query): array
    {
        $enrollmentId = Identifiers::enrollmentId($query->enrollmentId);
        $enrollment = $this->enrollments->findById($enrollmentId)
            ?? throw EnrollmentNotFoundException::forId($query->enrollmentId);

        $this->policy->requireSelfOrManager($query->actorUserId, $enrollment);

        return [
            'id' => $enrollment->id()->value(),
            'organisationId' => $enrollment->organisationId()->value(),
            'learnerUserId' => $enrollment->learnerUserId()->value(),
            'courseId' => $enrollment->courseId(),
            'courseVersionId' => $enrollment->courseVersionId(),
            'status' => $enrollment->status()->value,
            'enrolledAt' => $enrollment->enrolledAt()->format(\DATE_ATOM),
            'completedAt' => $enrollment->completedAt()?->format(\DATE_ATOM),
            'cancelledAt' => $enrollment->cancelledAt()?->format(\DATE_ATOM),
            'lessonProgress' => $this->learningProgress->lessonsForEnrollment($enrollment->id()->value()),
            'moduleProgress' => $this->learningProgress->modulesForEnrollment($enrollment->id()->value()),
            'completion' => $this->completionPayload($enrollment),
        ];
    }

    /**
     * @return list<array{
     *     id: string,
     *     status: string,
     *     courseId: string,
     *     courseVersionId: string,
     *     enrolledAt: string,
     *     completedAt: null|string,
     *     cancelledAt: null|string
     * }>
     */
    public function listEnrollments(ListEnrollmentsQuery $query): array
    {
        return array_map(
            static fn (Enrollment $enrollment): array => [
                'id' => $enrollment->id()->value(),
                'status' => $enrollment->status()->value,
                'courseId' => $enrollment->courseId(),
                'courseVersionId' => $enrollment->courseVersionId(),
                'enrolledAt' => $enrollment->enrolledAt()->format(\DATE_ATOM),
                'completedAt' => $enrollment->completedAt()?->format(\DATE_ATOM),
                'cancelledAt' => $enrollment->cancelledAt()?->format(\DATE_ATOM),
            ],
            $this->enrollments->listForLearner(UserIdReference::fromString($query->actorUserId)),
        );
    }

    /**
     * @return null|array{id: string, completedAt: string}
     */
    private function completionPayload(Enrollment $enrollment): ?array
    {
        $completion = $this->completions->findByEnrollment($enrollment->id()->value());

        if (null === $completion) {
            return null;
        }

        return [
            'id' => $completion->id()->value(),
            'completedAt' => $completion->completedAt()->format(\DATE_ATOM),
        ];
    }
}
