<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Unit\Enrollment\Application\Service;

use SovereignStack\Lms\Enrollment\Application\Command\CompleteEnrollmentCommand;
use SovereignStack\Lms\Learning\Application\Contract\CannotCompleteEmptyCourseException;
use SovereignStack\Lms\Learning\Application\Contract\IncompleteModulesException;
use SovereignStack\Lms\Model\Enrollment\Enum\EnrollmentStatus;
use SovereignStack\Lms\Model\Enrollment\Exception\InvalidEnrollmentTransitionException;
use SovereignStack\Lms\Model\Learning\Enum\ProgressStatus;
use SovereignStack\Lms\Shared\Application\Exception\ForbiddenException;
use SovereignStack\Lms\Tests\Support\Fakes\FakePermissionChecker;
use SovereignStack\Lms\Tests\Unit\Enrollment\Application\ApplicationTestCase;

/**
 * @internal
 *
 * @coversNothing
 */
final class LearningServiceCompletionTest extends ApplicationTestCase
{
    private const OPTIONAL_MODULE_ID = '01900000-0000-7000-8000-000000000015';
    private const OPTIONAL_LESSON_ID = '01900000-0000-7000-8000-000000000016';

    public function testLearnerCanCompleteWhenRequiredModulesAreDone(): void
    {
        $this->publishedCourse();
        $enrollment = $this->activeEnrollment();
        $this->seedModuleProgress($enrollment->id()->value(), self::MODULE_ID, ProgressStatus::COMPLETED);

        $completionId = $this->completeHandler()->completeEnrollment(new CompleteEnrollmentCommand(
            self::LEARNER_ID,
            $enrollment->id()->value(),
        ));

        self::assertSame($completionId->value(), $this->completions->findByEnrollment($enrollment->id()->value())?->id()->value());
        self::assertSame(EnrollmentStatus::COMPLETED, $this->enrollments->findById($enrollment->id())?->status());
        self::assertTrue($this->audit->hasEvent('enrollment.completed'));
        self::assertTrue($this->outbox->hasEvent('EnrollmentCompleted'));
    }

    public function testCompletionIsIdempotent(): void
    {
        $this->publishedCourse();
        $enrollment = $this->activeEnrollment();
        $this->seedModuleProgress($enrollment->id()->value(), self::MODULE_ID, ProgressStatus::COMPLETED);

        $handler = $this->completeHandler();
        $first = $handler->completeEnrollment(new CompleteEnrollmentCommand(self::LEARNER_ID, $enrollment->id()->value()));
        $second = $handler->completeEnrollment(new CompleteEnrollmentCommand(self::LEARNER_ID, $enrollment->id()->value()));

        self::assertSame($first, $second);
        self::assertSame(1, \count($this->completions->completions));
        self::assertSame(1, $this->auditCount('enrollment.completed'));
        self::assertSame(1, \count($this->outbox->messages));
    }

    public function testUnrelatedActorCannotCompleteAnAlreadyCompletedEnrollment(): void
    {
        $this->publishedCourse();
        $enrollment = $this->activeEnrollment();
        $this->seedModuleProgress($enrollment->id()->value(), self::MODULE_ID, ProgressStatus::COMPLETED);

        $handler = $this->completeHandler();
        $handler->completeEnrollment(new CompleteEnrollmentCommand(self::LEARNER_ID, $enrollment->id()->value()));

        $this->setPermissions(new FakePermissionChecker(['user.manage']));

        $this->expectException(ForbiddenException::class);

        $this->completeHandler()->completeEnrollment(new CompleteEnrollmentCommand(self::OTHER_ID, $enrollment->id()->value()));
    }

    public function testEmptyCourseCannotBeCompleted(): void
    {
        $this->publishCourse([]);
        $enrollment = $this->activeEnrollment();

        $this->expectException(CannotCompleteEmptyCourseException::class);

        $this->completeHandler()->completeEnrollment(new CompleteEnrollmentCommand(self::LEARNER_ID, $enrollment->id()->value()));
    }

    public function testIncompleteRequiredModuleIsRejected(): void
    {
        $this->publishedCourse();
        $enrollment = $this->activeEnrollment();

        $this->expectException(IncompleteModulesException::class);

        $this->completeHandler()->completeEnrollment(new CompleteEnrollmentCommand(self::LEARNER_ID, $enrollment->id()->value()));
    }

    public function testRequiredModuleWithoutLessonsRemainsIncomplete(): void
    {
        $this->publishCourse([
            $this->module(self::MODULE_ID, 'Empty required module', true, []),
        ]);
        $enrollment = $this->activeEnrollment();

        $this->expectException(IncompleteModulesException::class);

        $this->completeHandler()->completeEnrollment(new CompleteEnrollmentCommand(self::LEARNER_ID, $enrollment->id()->value()));
    }

    public function testIncompleteOptionalModuleDoesNotBlockCompletion(): void
    {
        $this->publishCourse([
            $this->module(self::MODULE_ID, 'Required', true, [$this->lesson(self::LESSON_ID)]),
            $this->module(self::OPTIONAL_MODULE_ID, 'Optional', false, [$this->lesson(self::OPTIONAL_LESSON_ID)]),
        ]);
        $enrollment = $this->activeEnrollment();
        $this->seedModuleProgress($enrollment->id()->value(), self::MODULE_ID, ProgressStatus::COMPLETED);

        $completionId = $this->completeHandler()->completeEnrollment(new CompleteEnrollmentCommand(
            self::LEARNER_ID,
            $enrollment->id()->value(),
        ));

        self::assertSame($completionId->value(), $this->completions->findByEnrollment($enrollment->id()->value())?->id()->value());
        self::assertSame(EnrollmentStatus::COMPLETED, $this->enrollments->findById($enrollment->id())?->status());
        self::assertNull($this->moduleProgress->findByEnrollmentAndModule(
            $enrollment->id()->value(),
            self::OPTIONAL_MODULE_ID,
        ));
    }

    public function testUnrelatedActorIsDenied(): void
    {
        $this->publishedCourse();
        $enrollment = $this->activeEnrollment();
        $this->seedModuleProgress($enrollment->id()->value(), self::MODULE_ID, ProgressStatus::COMPLETED);
        $this->setPermissions(new FakePermissionChecker(['user.manage']));

        $this->expectException(ForbiddenException::class);

        $this->completeHandler()->completeEnrollment(new CompleteEnrollmentCommand(self::OTHER_ID, $enrollment->id()->value()));
    }

    public function testCancelledEnrollmentCannotBeCompleted(): void
    {
        $this->publishedCourse();
        $enrollment = $this->activeEnrollment();
        $enrollment->cancel($this->clock->now());
        $this->enrollments->save($enrollment);

        $this->expectException(InvalidEnrollmentTransitionException::class);

        $this->completeHandler()->completeEnrollment(new CompleteEnrollmentCommand(self::LEARNER_ID, $enrollment->id()->value()));
    }
}
