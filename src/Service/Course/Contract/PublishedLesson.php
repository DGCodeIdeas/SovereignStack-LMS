<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Course\Contract;

final readonly class PublishedLesson
{
    public function __construct(
        public string $id,
        public string $title,
        public string $contentHtml = '',
    ) {}
}
