<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Model\Course\Exception;

use SovereignStack\Lms\Support\Exception\ModelException;

final class InvalidCourseContentException extends ModelException
{
    public static function forField(string $field, string $reason): self
    {
        return new self(sprintf('Invalid course content field "%s": %s.', $field, $reason));
    }
}
