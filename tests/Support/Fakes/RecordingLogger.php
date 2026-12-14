<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Support\Fakes;

use Psr\Log\AbstractLogger;

final class RecordingLogger extends AbstractLogger
{
    /**
     * @var list<array{level: mixed, message: string, context: array<array-key, mixed>}>
     */
    public array $records = [];

    /**
     * @param array<array-key, mixed> $context
     * @param mixed                   $level
     */
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->records[] = [
            'level' => $level,
            'message' => (string) $message,
            'context' => $context,
        ];
    }

    public function hasError(string $message): bool
    {
        foreach ($this->records as $record) {
            if ('error' === $record['level'] && $message === $record['message']) {
                return true;
            }
        }

        return false;
    }
}
