<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Support\Correlation;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

final readonly class CorrelationIdProcessor implements ProcessorInterface
{
    public function __construct(private CorrelationIdHolder $holder) {}

    public function __invoke(LogRecord $record): LogRecord
    {
        $correlationId = $this->holder->get();

        if (null !== $correlationId) {
            $record->extra['correlation_id'] = $correlationId;
        }

        return $record;
    }
}
