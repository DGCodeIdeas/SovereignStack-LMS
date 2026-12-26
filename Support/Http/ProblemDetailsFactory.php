<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Support\Http;

use SovereignStack\Lms\Support\Exception\ApplicationException;
use SovereignStack\Lms\Support\Exception\ConflictException;
use SovereignStack\Lms\Support\Exception\ForbiddenException;
use SovereignStack\Lms\Support\Exception\ModelException;
use SovereignStack\Lms\Support\Exception\NotFoundException;
use SovereignStack\Lms\Support\Exception\ValidationException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final readonly class ProblemDetailsFactory
{
    public const CONTENT_TYPE = 'application/problem+json; charset=utf-8';

    private const TYPE_BASE = 'https://sovereignstack.dev/problems/';

    private const GENERIC_DETAIL = 'The request could not be completed.';

    /**
     * @var array<int, string>
     */
    private const SAFE_HTTP_DETAILS = [
        400 => 'The request could not be processed as submitted.',
        401 => 'Authentication is required to access this resource.',
        403 => 'You are not allowed to perform this action.',
        404 => 'The requested resource was not found.',
        405 => 'The HTTP method is not allowed for this resource.',
        409 => 'The request conflicts with the current state of the resource.',
        429 => 'Too many requests. Please try again later.',
    ];

    public function fromThrowable(\Throwable $exception, string $correlationId, string $instance): JsonResponse
    {
        $problem = $this->map($exception);
        $extra = [];

        if ($exception instanceof ValidationException) {
            $extra['errors'] = $exception->errors();
        }

        return $this->create(
            $problem['status'],
            $problem['type'],
            $problem['title'],
            $problem['detail'],
            $instance,
            $correlationId,
            $extra,
        );
    }

    /**
     * @param array<string, mixed> $extra
     */
    public function create(
        int $status,
        string $type,
        string $title,
        string $detail,
        string $instance,
        string $correlationId,
        array $extra = [],
    ): JsonResponse {
        $payload = [
            'type' => self::TYPE_BASE.$type,
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
            'instance' => $instance,
            'correlation_id' => $correlationId,
        ];

        foreach ($extra as $key => $value) {
            $payload[$key] = $value;
        }

        $response = new JsonResponse($payload, $status);
        $response->headers->set('Content-Type', self::CONTENT_TYPE);

        return $response;
    }

    /**
     * @return array{status: int, type: string, title: string, detail: string}
     */
    private function map(\Throwable $exception): array
    {
        if ($exception instanceof ValidationException) {
            return [
                'status' => Response::HTTP_BAD_REQUEST,
                'type' => 'validation-failed',
                'title' => 'Validation failed',
                'detail' => $exception->getMessage(),
            ];
        }

        if ($exception instanceof NotFoundException) {
            return [
                'status' => Response::HTTP_NOT_FOUND,
                'type' => 'not-found',
                'title' => 'Not Found',
                'detail' => $exception->getMessage(),
            ];
        }

        if ($exception instanceof ConflictException) {
            return [
                'status' => Response::HTTP_CONFLICT,
                'type' => 'conflict',
                'title' => 'Conflict',
                'detail' => $exception->getMessage(),
            ];
        }

        if ($exception instanceof ForbiddenException) {
            return [
                'status' => Response::HTTP_FORBIDDEN,
                'type' => 'forbidden',
                'title' => 'Forbidden',
                'detail' => $exception->getMessage(),
            ];
        }

        if ($exception instanceof ModelException) {
            return [
                'status' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'type' => 'model-violation',
                'title' => 'Unprocessable Entity',
                'detail' => $exception->getMessage(),
            ];
        }

        if ($exception instanceof ApplicationException) {
            return [
                'status' => Response::HTTP_BAD_REQUEST,
                'type' => 'application-error',
                'title' => 'Bad Request',
                'detail' => $exception->getMessage(),
            ];
        }

        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();

            return [
                'status' => $status,
                'type' => 'http-'.$status,
                'title' => Response::$statusTexts[$status] ?? 'Error',
                'detail' => self::SAFE_HTTP_DETAILS[$status] ?? self::GENERIC_DETAIL,
            ];
        }

        return [
            'status' => Response::HTTP_INTERNAL_SERVER_ERROR,
            'type' => 'internal-error',
            'title' => 'Internal Server Error',
            'detail' => 'An unexpected error occurred.',
        ];
    }
}
