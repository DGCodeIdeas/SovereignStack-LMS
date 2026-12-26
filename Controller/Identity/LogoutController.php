<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Controller\Identity;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LogoutController extends AbstractController
{
    #[Route('/logout', name: 'app_logout', methods: ['GET'])]
    #[Route('/logout', name: 'security_logout_post', methods: ['POST'])]
    public function __invoke(): Response
    {
        return new Response('', Response::HTTP_METHOD_NOT_ALLOWED, ['Allow' => 'POST']);
    }
}
