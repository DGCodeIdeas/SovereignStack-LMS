<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Model\Identity\Exception;

use SovereignStack\Lms\Support\Exception\NotFoundException;

final class RoleNotFoundException extends NotFoundException
{
    public static function forCode(string $code): self
    {
        return new self(sprintf('Role "%s" was not found.', $code));
    }
}
