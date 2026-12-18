<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Unit\Course\Application\Service;

use SovereignStack\Lms\Course\Application\Command\CreateDraftVersionCommand;
use SovereignStack\Lms\Model\Course\Enum\CourseVersionStatus;
use SovereignStack\Lms\Service\Course\CoursePublishingService;
use SovereignStack\Lms\Shared\Application\Exception\ConflictException;
use SovereignStack\Lms\Tests\Unit\Course\Application\CourseApplicationTestCase;

/**
 * @internal
 *
 * @coversNothing
 */
final class CoursePublishingDraftVersionTest extends CourseApplicationTestCase
{
    public function testCreatesNextDraftVersionFromPublishedVersion(): void
    {
        [$course, $published] = $this->publishedCourse();

        $versionId = $this->handler()->createDraftVersion(new CreateDraftVersionCommand(self::OWNER_ID, $course->id()->value()));

        $draft = $this->versions->findById($versionId);
        self::assertNotNull($draft);
        self::assertSame(2, $draft->versionNumber());
        self::assertSame(CourseVersionStatus::DRAFT, $draft->status());
        self::assertSame($published->title(), $draft->title());
        self::assertSame($published->description(), $draft->description());
        self::assertCount(2, $this->versions->listByCourse($course->id()));
        self::assertTrue($this->audit->hasEvent('course.draft_version_created'));
    }

    public function testRejectsWhenDraftAlreadyExists(): void
    {
        [$course] = $this->draftCourse();

        $this->expectException(ConflictException::class);

        $this->handler()->createDraftVersion(new CreateDraftVersionCommand(self::OWNER_ID, $course->id()->value()));
    }

    private function handler(): CoursePublishingService
    {
        return $this->publishingService();
    }
}
