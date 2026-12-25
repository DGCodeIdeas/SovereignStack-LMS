<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Learning\Contract;

interface ProgressInterface
{
    public function parse(string $status): string;
}
