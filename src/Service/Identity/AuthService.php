<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Identity;

use Psr\Log\LoggerInterface;
use SovereignStack\Lms\Identity\Application\Command\RegisterUserCommand;
use SovereignStack\Lms\Identity\Application\Command\RequestPasswordResetCommand;
use SovereignStack\Lms\Identity\Application\Command\ResetPasswordCommand;
use SovereignStack\Lms\Identity\Application\Command\VerifyEmailCommand;
use SovereignStack\Lms\Identity\Application\Contract\PasswordHasherInterface;
use SovereignStack\Lms\Identity\Application\Policy\PasswordPolicy;
use SovereignStack\Lms\Model\Identity\Entity\User;
use SovereignStack\Lms\Model\Identity\Entity\UserProfile;
use SovereignStack\Lms\Model\Identity\Enum\TokenPurpose;
use SovereignStack\Lms\Model\Identity\Enum\UserStatus;
use SovereignStack\Lms\Model\Identity\Exception\EmailAlreadyRegisteredException;
use SovereignStack\Lms\Model\Identity\Exception\UserNotFoundException;
use SovereignStack\Lms\Model\Identity\ValueObject\Email;
use SovereignStack\Lms\Model\Identity\ValueObject\RoleIdentifier;
use SovereignStack\Lms\Model\Identity\ValueObject\UserId;
use SovereignStack\Lms\Repository\Identity\RoleRepositoryInterface;
use SovereignStack\Lms\Repository\Identity\UserProfileRepositoryInterface;
use SovereignStack\Lms\Repository\Identity\UserRepositoryInterface;
use SovereignStack\Lms\Shared\Application\Exception\ValidationException;
use SovereignStack\Lms\Support\Audit\AuditLoggerInterface;
use SovereignStack\Lms\Support\Clock\ClockInterface;
use SovereignStack\Lms\Support\Database\TransactionManagerInterface;
use SovereignStack\Lms\Support\Identifier\UuidGeneratorInterface;
use SovereignStack\Lms\Support\Mail\AccountMailerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

final readonly class AuthService
{
    public function __construct(
        private UserRepositoryInterface $users,
        private UserProfileRepositoryInterface $profiles,
        private PasswordHasherInterface $hasher,
        private UserTokenService $tokens,
        private AccountMailerInterface $mailer,
        private AuditLoggerInterface $audit,
        private TransactionManagerInterface $transactions,
        private UuidGeneratorInterface $uuid,
        private ClockInterface $clock,
        private RoleRepositoryInterface $roles,
        private LoggerInterface $logger,
    ) {}

    public function register(RegisterUserCommand $command): UserId
    {
        $email = $this->normalizeEmail($command->email);
        PasswordPolicy::assertValid($command->plainPassword, $email->value());

        if ($this->users->emailExists($email)) {
            throw EmailAlreadyRegisteredException::forEmail($email->value());
        }

        $now = $this->clock->now();
        $userId = UserId::fromString($this->uuid->generate());

        $user = User::register($userId, $email, $this->hasher->hash($command->plainPassword), $now);
        $profile = UserProfile::create(
            $this->uuid->generate(),
            $userId,
            $this->displayName($command->displayName, $email),
            'UTC',
            [],
            $now,
        );

        $rawToken = $this->transactions->transactional(function () use ($user, $profile, $userId, $now): string {
            $this->users->save($user);
            $this->profiles->save($profile);
            $this->roles->assign(
                $userId,
                RoleIdentifier::fromString(RoleIdentifier::LMS_LEARNER),
                null,
                null,
                $now,
            );

            $rawToken = $this->tokens->issue($userId, TokenPurpose::EMAIL_VERIFICATION, $now);

            $this->audit->record('user.registered', null, null, 'user', $userId->value());

            return $rawToken;
        });

        try {
            $this->mailer->sendEmailVerification($email, $rawToken);
        } catch (TransportExceptionInterface $exception) {
            $this->logger->error('Verification email delivery failed after registration.', [
                'user_id' => $userId->value(),
                'exception' => $exception,
            ]);
        }

        return $userId;
    }

    public function verifyEmail(VerifyEmailCommand $command): void
    {
        $this->transactions->transactional(function () use ($command): void {
            $userId = $this->tokens->consume($command->rawToken, TokenPurpose::EMAIL_VERIFICATION);
            $user = $this->users->findById($userId) ?? throw UserNotFoundException::forId($userId->value());

            $user->verifyEmail($this->clock->now());
            $this->users->save($user);

            $this->audit->record('user.email_verified', $userId->value(), null, 'user', $userId->value());
        });
    }

    public function requestPasswordReset(RequestPasswordResetCommand $command): void
    {
        try {
            $email = Email::fromString($command->email);
        } catch (\InvalidArgumentException) {
            return;
        }

        $user = $this->users->findByEmail($email);

        if (null === $user || UserStatus::ACTIVE !== $user->status()) {
            return;
        }

        $rawToken = $this->tokens->issue($user->id(), TokenPurpose::PASSWORD_RESET);

        try {
            $this->mailer->sendPasswordReset($email, $rawToken);
        } catch (TransportExceptionInterface $exception) {
            $this->logger->error('Password reset email delivery failed after token issuance.', [
                'user_id' => $user->id()->value(),
                'exception' => $exception,
            ]);
        }
    }

    public function resetPassword(ResetPasswordCommand $command): void
    {
        $this->transactions->transactional(function () use ($command): void {
            $userId = $this->tokens->consume($command->rawToken, TokenPurpose::PASSWORD_RESET);
            $user = $this->users->findById($userId) ?? throw UserNotFoundException::forId($userId->value());

            PasswordPolicy::assertValid($command->plainPassword, $user->email()->value());

            $user->changePassword($this->hasher->hash($command->plainPassword), $this->clock->now());
            $this->users->save($user);

            $this->audit->record('user.password_reset', $userId->value(), null, 'user', $userId->value());
        });
    }

    private function normalizeEmail(string $email): Email
    {
        try {
            return Email::fromString($email);
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withErrors(['email' => [$exception->getMessage()]]);
        }
    }

    private function displayName(string $displayName, Email $email): string
    {
        $trimmed = trim($displayName);

        if ('' !== $trimmed) {
            return $trimmed;
        }

        $localPart = strstr($email->value(), '@', true);

        return false === $localPart || '' === $localPart ? $email->value() : $localPart;
    }
}
