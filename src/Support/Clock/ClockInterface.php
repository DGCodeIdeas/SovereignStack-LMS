<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Support\Clock;

interface ClockInterface
{
    public function now(): \DateTimeImmutable;
}
