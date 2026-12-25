<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Support\Identifier;

final readonly class RandomTokenGenerator implements TokenGeneratorInterface
{
    public function generate(): string
    {
        return bin2hex(random_bytes(32));
    }
}
