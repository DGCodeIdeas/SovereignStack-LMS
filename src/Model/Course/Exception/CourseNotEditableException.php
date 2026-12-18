<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Model\Course\Exception;

use SovereignStack\Lms\Model\Course\Enum\CourseVersionStatus;
use SovereignStack\Lms\Shared\Domain\Exception\DomainException;

final class CourseNotEditableException extends DomainException
{
    public static function forStatus(CourseVersionStatus $status): self
    {
        return new self(sprintf('Course versions in status "%s" cannot be edited; only drafts are editable.', $status->value));
    }

    public static function immutable(CourseVersionStatus $status): self
    {
        return new self(sprintf('Course versions in status "%s" are immutable.', $status->value));
    }
}
