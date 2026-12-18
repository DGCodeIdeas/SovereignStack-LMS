<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Unit\Course\Application\Fakes;

use SovereignStack\Lms\Model\Course\Entity\LessonContent;
use SovereignStack\Lms\Model\Course\ValueObject\LessonId;
use SovereignStack\Lms\Repository\Course\LessonContentRepositoryInterface;

final class InMemoryLessonContentRepository implements LessonContentRepositoryInterface
{
    /**
     * @var array<string, LessonContent>
     */
    public array $contents = [];

    public function save(LessonContent $content): void
    {
        $this->contents[$content->id()] = $content;
    }

    public function findByLesson(LessonId $lessonId): ?LessonContent
    {
        foreach ($this->contents as $content) {
            if ($content->lessonId()->equals($lessonId)) {
                return $content;
            }
        }

        return null;
    }
}
