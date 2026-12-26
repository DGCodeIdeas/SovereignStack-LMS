<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Support\Http;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final readonly class NoStoreResponseSubscriber implements EventSubscriberInterface
{
    private const SPA_PREFIX = '/spa-api/';

    public function __construct(
        private TokenStorageInterface $tokenStorage,
    ) {}

    /**
     * @return array<string, array{string, int}>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => ['onKernelResponse', -128],
        ];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        if (!$this->shouldMarkNoStore($event->getRequest())) {
            return;
        }

        $response = $event->getResponse();
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Vary', 'Cookie');
    }

    private function shouldMarkNoStore(Request $request): bool
    {
        if (str_starts_with($request->getPathInfo(), self::SPA_PREFIX)) {
            return true;
        }

        return $this->tokenStorage->getToken()?->getUser() instanceof UserInterface;
    }
}
