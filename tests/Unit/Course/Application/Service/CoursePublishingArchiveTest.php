<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Unit\Course\Application\Service;

use SovereignStack\Lms\Course\Application\Command\ArchiveCourseCommand;
use SovereignStack\Lms\Model\Course\Enum\CourseVersionStatus;
use SovereignStack\Lms\Model\Course\Exception\CourseVersionNotFoundException;
use SovereignStack\Lms\Service\Course\CoursePublishingService;
use SovereignStack\Lms\Tests\Unit\Course\Application\CourseApplicationTestCase;

/**
 * @internal
 *
 * @coversNothing
 */
final class CoursePublishingArchiveTest extends CourseApplicationTestCase
{
    public function testArchivesPublishedVersionAndClearsReferences(): void
    {
        [$course, $version] = $this->publishedCourse();

        $this->handler()->archive(new ArchiveCourseCommand(self::ACTOR_ID, $course->id()->value()));

        self::assertSame(CourseVersionStatus::ARCHIVED, $version->status());
        self::assertNull($course->currentPublishedVersionId());
        self::assertNull($course->currentPublishedVersionCourseId());
        self::assertSame(1, $this->courses->publishedVersionClears);
        self::assertTrue($this->audit->hasEvent('course.archived'));
    }

    public function testRejectsCourseWithoutPublishedVersion(): void
    {
        [$course] = $this->draftCourse();

        $this->expectException(CourseVersionNotFoundException::class);

        $this->handler()->archive(new ArchiveCourseCommand(self::ACTOR_ID, $course->id()->value()));
    }

    private function handler(): CoursePublishingService
    {
        return $this->publishingService();
    }
}
