<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Support\Fakes;

use SovereignStack\Lms\Identity\Domain\ValueObject\Email;
use SovereignStack\Lms\Shared\Application\Mail\AccountMailerInterface;
use Symfony\Component\Mailer\Exception\TransportException;

final class FailingAccountMailer implements AccountMailerInterface
{
    public function sendEmailVerification(Email $email, string $rawToken): void
    {
        throw new TransportException('Mail transport is unavailable.');
    }

    public function sendPasswordReset(Email $email, string $rawToken): void
    {
        throw new TransportException('Mail transport is unavailable.');
    }
}
