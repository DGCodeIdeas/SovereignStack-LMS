<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Security;

use SovereignStack\Lms\Support\Correlation\CorrelationIdSubscriber;
use SovereignStack\Lms\Support\Http\ProblemDetailsFactory;
use SovereignStack\Lms\Support\Identifier\UuidGeneratorInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

final readonly class SpaAuthenticationEntryPoint implements AuthenticationEntryPointInterface
{
    public function __construct(
        private ProblemDetailsFactory $problems,
        private UuidGeneratorInterface $uuidGenerator,
    ) {}

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        $response = $this->problems->create(
            Response::HTTP_UNAUTHORIZED,
            'authentication-required',
            'Unauthorized',
            'Authentication is required to access this resource.',
            $request->getPathInfo(),
            $this->correlationId($request),
        );
        $response->headers->set('X-Auth-Redirect', '/login');

        return $response;
    }

    private function correlationId(Request $request): string
    {
        $correlationId = $request->attributes->get(CorrelationIdSubscriber::ATTRIBUTE);

        if (\is_string($correlationId) && '' !== $correlationId) {
            return $correlationId;
        }

        $correlationId = $this->uuidGenerator->generate();
        $request->attributes->set(CorrelationIdSubscriber::ATTRIBUTE, $correlationId);

        return $correlationId;
    }
}
