<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Support\Exception;

use SovereignStack\Lms\Support\ErrorCode;

class ModelException extends \RuntimeException
{
    public function __construct(
        string $message = '',
        private readonly ErrorCode $errorCode = ErrorCode::MODEL_VIOLATION,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function errorCode(): ErrorCode
    {
        return $this->errorCode;
    }
}
