<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Model\Enrollment\Enum;

enum EnrollmentStatus: string
{
    case ACTIVE = 'active';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';
}
