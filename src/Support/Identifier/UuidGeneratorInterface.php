<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Support\Identifier;

interface UuidGeneratorInterface
{
    public function generate(): string;
}
