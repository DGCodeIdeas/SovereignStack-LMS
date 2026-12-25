<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Support\Clock;

final readonly class SystemClock implements ClockInterface
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}
