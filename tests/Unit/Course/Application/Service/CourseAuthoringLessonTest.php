<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Unit\Course\Application\Service;

use SovereignStack\Lms\Course\Application\Command\AddLessonCommand;
use SovereignStack\Lms\Course\Application\Command\RemoveLessonCommand;
use SovereignStack\Lms\Course\Application\Command\ReorderLessonsCommand;
use SovereignStack\Lms\Model\Course\Entity\Lesson;
use SovereignStack\Lms\Model\Course\Exception\CourseModuleNotFoundException;
use SovereignStack\Lms\Model\Course\Exception\CourseNotEditableException;
use SovereignStack\Lms\Service\Course\CourseAuthoringService;
use SovereignStack\Lms\Shared\Application\Exception\ValidationException;
use SovereignStack\Lms\Tests\Unit\Course\Application\CourseApplicationTestCase;

/**
 * @internal
 *
 * @coversNothing
 */
final class CourseAuthoringLessonTest extends CourseApplicationTestCase
{
    public function testAddLessonAppendsAtNextPosition(): void
    {
        [$course, $version] = $this->draftCourse();
        $module = $this->addModule($version);
        $this->addLesson($module, 'Existing');

        $lessonId = $this->addHandler()->addLesson(new AddLessonCommand(
            self::OWNER_ID,
            $course->id()->value(),
            $module->id()->value(),
            '  New lesson ',
        ));

        $lesson = $this->lessons->findById($lessonId);
        self::assertNotNull($lesson);
        self::assertSame('New lesson', $lesson->title());
        self::assertSame(1, $lesson->position());
        self::assertTrue($this->audit->hasEvent('course.lesson_added'));
    }

    public function testAddLessonRejectsModuleFromAnotherCourse(): void
    {
        [$course] = $this->draftCourse();
        [, $otherVersion] = $this->draftCourse('other', '01900000-0000-7000-8000-000000000020');
        $foreignModule = $this->addModule($otherVersion);

        $this->expectException(CourseModuleNotFoundException::class);

        $this->addHandler()->addLesson(new AddLessonCommand(
            self::OWNER_ID,
            $course->id()->value(),
            $foreignModule->id()->value(),
            'Lesson',
        ));
    }

    public function testAddLessonRejectsPublishedVersion(): void
    {
        [$course] = $this->publishedCourse();

        $this->expectException(CourseNotEditableException::class);

        $this->addHandler()->addLesson(new AddLessonCommand(
            self::OWNER_ID,
            $course->id()->value(),
            '01900000-0000-7000-8000-000000000099',
            'Lesson',
        ));
    }

    public function testRemoveLessonCompactsPositions(): void
    {
        [$course, $version] = $this->draftCourse();
        $module = $this->addModule($version);
        $first = $this->addLesson($module, 'First');
        $second = $this->addLesson($module, 'Second');
        $third = $this->addLesson($module, 'Third');

        $this->removeHandler()->removeLesson(new RemoveLessonCommand(
            self::OWNER_ID,
            $course->id()->value(),
            $module->id()->value(),
            $second->id()->value(),
        ));

        $remaining = $this->lessons->listByModule($module->id());
        self::assertSame([$first->id()->value(), $third->id()->value()], $this->ids($remaining));
        self::assertSame([0, 1], array_map(static fn (Lesson $lesson): int => $lesson->position(), $remaining));
        self::assertTrue($this->audit->hasEvent('course.lesson_removed'));
    }

    public function testReorderLessonsAppliesExactSet(): void
    {
        [$course, $version] = $this->draftCourse();
        $module = $this->addModule($version);
        $first = $this->addLesson($module, 'First');
        $second = $this->addLesson($module, 'Second');
        $third = $this->addLesson($module, 'Third');

        $ordered = $this->reorderHandler()->reorderLessons(new ReorderLessonsCommand(
            self::OWNER_ID,
            $course->id()->value(),
            $module->id()->value(),
            [$second->id()->value(), $third->id()->value(), $first->id()->value()],
        ));

        self::assertSame([$second->id()->value(), $third->id()->value(), $first->id()->value()], $ordered);
        self::assertSame($ordered, $this->ids($this->lessons->listByModule($module->id())));
        self::assertTrue($this->audit->hasEvent('course.lessons_reordered'));
    }

    public function testReorderLessonsRejectsForeignLesson(): void
    {
        [$course, $version] = $this->draftCourse();
        $module = $this->addModule($version);
        $first = $this->addLesson($module, 'First');
        $second = $this->addLesson($module, 'Second');
        $foreign = $this->addLesson($module, 'Foreign');
        $this->lessons->delete($foreign->id());

        try {
            $this->reorderHandler()->reorderLessons(new ReorderLessonsCommand(
                self::OWNER_ID,
                $course->id()->value(),
                $module->id()->value(),
                [$second->id()->value(), $first->id()->value(), $foreign->id()->value()],
            ));
            self::fail('An unknown lesson must be rejected.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('lessonIds', $exception->errors());
        }
    }

    private function addHandler(): CourseAuthoringService
    {
        return $this->authoringService();
    }

    private function removeHandler(): CourseAuthoringService
    {
        return $this->authoringService();
    }

    private function reorderHandler(): CourseAuthoringService
    {
        return $this->authoringService();
    }

    /**
     * @param list<Lesson> $lessons
     *
     * @return list<string>
     */
    private function ids(array $lessons): array
    {
        return array_map(static fn (Lesson $lesson): string => $lesson->id()->value(), $lessons);
    }
}
