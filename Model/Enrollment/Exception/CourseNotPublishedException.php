<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Model\Enrollment\Exception;

use SovereignStack\Lms\Support\Exception\ModelException;

final class CourseNotPublishedException extends ModelException
{
    public static function forCourse(string $courseId): self
    {
        return new self(sprintf('Course "%s" has no published version and cannot be enrolled in.', $courseId));
    }
}
