<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Support\Identifier;

interface TokenGeneratorInterface
{
    public function generate(): string;
}
