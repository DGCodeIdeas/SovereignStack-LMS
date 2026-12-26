<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Support\Http;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final readonly class SecurityHeadersSubscriber implements EventSubscriberInterface
{
    private const CONTENT_SECURITY_POLICY = "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";

    private const TOKEN_BEARING_PREFIXES = [
        '/reset-password',
        '/verify/email',
    ];

    private const DEV_TOOLING_PREFIXES = [
        '/_profiler',
        '/_wdt',
    ];

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => ['onKernelResponse', -256],
        ];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $path = $request->getPathInfo();

        if ($this->isDevToolingPath($path)) {
            return;
        }

        $response = $event->getResponse();
        $response->headers->set('Content-Security-Policy', self::CONTENT_SECURITY_POLICY);
        $response->headers->set('Referrer-Policy', $this->referrerPolicy($path));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
    }

    private function referrerPolicy(string $path): string
    {
        foreach (self::TOKEN_BEARING_PREFIXES as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return 'no-referrer';
            }
        }

        return 'strict-origin-when-cross-origin';
    }

    private function isDevToolingPath(string $path): bool
    {
        foreach (self::DEV_TOOLING_PREFIXES as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }
}
