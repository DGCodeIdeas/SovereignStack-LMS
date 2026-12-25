<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Model\Identity\Enum;

enum StatusChangeResult
{
    case CHANGED;
    case ALREADY_TARGET;
    case INACTIVE_OTHER;
}
