<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Identity\Application\Enum;

enum StatusChangeResult
{
    case CHANGED;
    case ALREADY_TARGET;
    case INACTIVE_OTHER;
}
