<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Security;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final readonly class SpaMutationGuardSubscriber implements EventSubscriberInterface
{
    private const SPA_PREFIX = '/spa-api/';

    private const SAFE_METHODS = [
        Request::METHOD_GET,
        Request::METHOD_HEAD,
        Request::METHOD_OPTIONS,
    ];

    public function __construct(
        private CsrfTokenManagerInterface $csrfTokens,
        private string $appBaseUrl,
    ) {}

    /**
     * @return array<string, array{string, int}>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 0],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        if (!str_starts_with($request->getPathInfo(), self::SPA_PREFIX)) {
            return;
        }

        if (\in_array($request->getMethod(), self::SAFE_METHODS, true)) {
            return;
        }

        if (!$this->hasSameOriginAssurance($request)) {
            throw new AccessDeniedHttpException('Same-origin request assurance is missing or invalid.');
        }

        if ('json' !== $request->getContentTypeFormat()) {
            throw new UnsupportedMediaTypeHttpException('SPA API mutations must use application/json.');
        }

        $token = $request->headers->get('X-CSRF-Token');

        if (!\is_string($token) || '' === $token || !$this->csrfTokens->isTokenValid(new CsrfToken('spa_api', $token))) {
            throw new AccessDeniedHttpException('A valid SPA API CSRF token is required.');
        }
    }

    private function hasSameOriginAssurance(Request $request): bool
    {
        $origin = $request->headers->get('Origin');
        $secFetchSite = $request->headers->get('Sec-Fetch-Site');
        $expectedOrigin = $this->expectedOrigin();

        $originValid = null !== $expectedOrigin && (null === $origin || 0 === strcasecmp($origin, $expectedOrigin));
        $secFetchSiteValid = null === $secFetchSite || 'same-origin' === $secFetchSite;

        return $originValid && $secFetchSiteValid && (null !== $origin || null !== $secFetchSite);
    }

    private function expectedOrigin(): ?string
    {
        $parts = parse_url($this->appBaseUrl);

        if (!\is_array($parts) || !isset($parts['scheme'], $parts['host']) || '' === $parts['host']) {
            return null;
        }

        $origin = strtolower($parts['scheme']).'://'.$parts['host'];

        if (isset($parts['port'])) {
            $origin .= ':'.$parts['port'];
        }

        return $origin;
    }
}
