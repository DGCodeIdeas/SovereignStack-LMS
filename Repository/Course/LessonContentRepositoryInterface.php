<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Repository\Course;

use SovereignStack\Lms\Model\Course\Entity\LessonContent;
use SovereignStack\Lms\Model\Course\ValueObject\LessonId;

interface LessonContentRepositoryInterface
{
    public function save(LessonContent $content): void;

    public function findByLesson(LessonId $lessonId): ?LessonContent;
}
