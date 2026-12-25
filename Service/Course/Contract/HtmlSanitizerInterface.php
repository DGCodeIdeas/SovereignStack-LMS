<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Course\Contract;

interface HtmlSanitizerInterface
{
    public function sanitize(string $html): string;
}
