<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Unit\Identity\Application;

use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use SovereignStack\Lms\Identity\Application\Command\ChangePasswordCommand;
use SovereignStack\Lms\Identity\Application\Command\RequestPasswordResetCommand;
use SovereignStack\Lms\Identity\Application\Command\ResetPasswordCommand;
use SovereignStack\Lms\Model\Identity\Entity\User;
use SovereignStack\Lms\Model\Identity\ValueObject\Email;
use SovereignStack\Lms\Model\Identity\ValueObject\UserId;
use SovereignStack\Lms\Service\Identity\AccountService;
use SovereignStack\Lms\Service\Identity\AuthService;
use SovereignStack\Lms\Service\Identity\UserTokenService;
use SovereignStack\Lms\Shared\Application\Exception\ForbiddenException;
use SovereignStack\Lms\Shared\Application\Exception\ValidationException;
use SovereignStack\Lms\Support\Mail\AccountMailerInterface;
use SovereignStack\Lms\Tests\Support\Fakes\FailingAccountMailer;
use SovereignStack\Lms\Tests\Support\Fakes\FakePasswordHasher;
use SovereignStack\Lms\Tests\Support\Fakes\FakeTokenGenerator;
use SovereignStack\Lms\Tests\Support\Fakes\FakeTransactionManager;
use SovereignStack\Lms\Tests\Support\Fakes\FixedClock;
use SovereignStack\Lms\Tests\Support\Fakes\InMemoryRoleRepository;
use SovereignStack\Lms\Tests\Support\Fakes\InMemoryUserProfileRepository;
use SovereignStack\Lms\Tests\Support\Fakes\InMemoryUserRepository;
use SovereignStack\Lms\Tests\Support\Fakes\InMemoryUserTokenRepository;
use SovereignStack\Lms\Tests\Support\Fakes\RecordingAccountMailer;
use SovereignStack\Lms\Tests\Support\Fakes\RecordingAuditLogger;
use SovereignStack\Lms\Tests\Support\Fakes\RecordingLogger;
use SovereignStack\Lms\Tests\Support\Fakes\SequentialUuidGenerator;

/**
 * @internal
 *
 * @coversNothing
 */
final class PasswordResetHandlerTest extends TestCase
{
    private const EMAIL = 'jane@example.com';
    private const CURRENT = 'correct-horse-battery';
    private const NEW_PASSWORD = 'an-entirely-new-secret';

    private FixedClock $clock;
    private InMemoryUserRepository $users;
    private InMemoryUserTokenRepository $tokens;
    private UserTokenService $tokenService;
    private RecordingAccountMailer $mailer;
    private RecordingAuditLogger $audit;
    private FakePasswordHasher $hasher;
    private FakeTransactionManager $transactions;
    private UserId $userId;

    protected function setUp(): void
    {
        $this->clock = new FixedClock(new \DateTimeImmutable('2026-11-14T10:00:00+00:00'));
        $this->users = new InMemoryUserRepository();
        $this->tokens = new InMemoryUserTokenRepository();
        $this->mailer = new RecordingAccountMailer();
        $this->audit = new RecordingAuditLogger();
        $this->hasher = new FakePasswordHasher();
        $this->transactions = new FakeTransactionManager();
        $this->tokenService = new UserTokenService($this->tokens, new FakeTokenGenerator(), new SequentialUuidGenerator(), $this->clock);

        $this->userId = UserId::fromString('01900000-0000-7000-8000-000000000001');
    }

    public function testRequestForUnknownEmailIsSilent(): void
    {
        $handler = $this->authService();

        $handler->requestPasswordReset(new RequestPasswordResetCommand('missing@example.com'));

        self::assertCount(0, $this->mailer->resets);
        self::assertSame(0, $this->tokens->count());
    }

    public function testRequestForInactiveUserIsSilent(): void
    {
        $this->seedUser(false);
        $handler = $this->authService();

        $handler->requestPasswordReset(new RequestPasswordResetCommand(self::EMAIL));

        self::assertCount(0, $this->mailer->resets);
    }

    public function testRequestIssuesTokenAndLogsWhenMailFails(): void
    {
        $this->seedUser(true);
        $logger = new RecordingLogger();
        $handler = $this->authService(new FailingAccountMailer(), $logger);

        $handler->requestPasswordReset(new RequestPasswordResetCommand(self::EMAIL));

        self::assertSame(1, $this->tokens->count());
        self::assertTrue($logger->hasError('Password reset email delivery failed after token issuance.'));
    }

    public function testValidPasswordResetChangesPasswordAndAudits(): void
    {
        $this->seedUser(true);
        $request = $this->authService();
        $request->requestPasswordReset(new RequestPasswordResetCommand(self::EMAIL));

        self::assertCount(1, $this->mailer->resets);
        $rawToken = $this->mailer->resets[0]['token'];

        $reset = $this->authService();
        $reset->resetPassword(new ResetPasswordCommand($rawToken, self::NEW_PASSWORD));

        $user = $this->users->findById($this->userId);
        self::assertNotNull($user);
        self::assertSame('hashed:'.self::NEW_PASSWORD, $user->passwordHash());
        self::assertTrue($this->audit->hasEvent('user.password_reset'));
        self::assertSame(1, $this->transactions->calls);
    }

    public function testWeakPasswordResetFailsInsideTransaction(): void
    {
        $this->seedUser(true);
        $request = $this->authService();
        $request->requestPasswordReset(new RequestPasswordResetCommand(self::EMAIL));

        $rawToken = $this->mailer->resets[0]['token'];
        $reset = $this->authService();

        try {
            $reset->resetPassword(new ResetPasswordCommand($rawToken, 'short'));
            self::fail('Expected a validation exception for the weak password.');
        } catch (ValidationException) {
            self::assertSame(1, $this->transactions->calls);
            self::assertFalse($this->audit->hasEvent('user.password_reset'));
        }
    }

    public function testChangePasswordWithWrongCurrentPasswordIsForbidden(): void
    {
        $this->seedUser(true);
        $handler = $this->accountService();

        $this->expectException(ForbiddenException::class);

        $handler->changePassword(new ChangePasswordCommand($this->userId->value(), 'wrong-password-value', self::NEW_PASSWORD));
    }

    public function testChangePasswordSucceedsAndAudits(): void
    {
        $this->seedUser(true);
        $handler = $this->accountService();

        $handler->changePassword(new ChangePasswordCommand($this->userId->value(), self::CURRENT, self::NEW_PASSWORD));

        $user = $this->users->findById($this->userId);
        self::assertNotNull($user);
        self::assertSame('hashed:'.self::NEW_PASSWORD, $user->passwordHash());
        self::assertTrue($this->audit->hasEvent('user.password_changed'));
    }

    private function seedUser(bool $active): void
    {
        $user = User::register(
            $this->userId,
            Email::fromString(self::EMAIL),
            $this->hasher->hash(self::CURRENT),
            $this->clock->now(),
        );

        if ($active) {
            $user->verifyEmail($this->clock->now());
        }

        $this->users->save($user);
    }

    private function authService(?AccountMailerInterface $mailer = null, ?LoggerInterface $logger = null): AuthService
    {
        return new AuthService(
            $this->users,
            new InMemoryUserProfileRepository(),
            $this->hasher,
            $this->tokenService,
            $mailer ?? $this->mailer,
            $this->audit,
            $this->transactions,
            new SequentialUuidGenerator(),
            $this->clock,
            new InMemoryRoleRepository(),
            $logger ?? new NullLogger(),
        );
    }

    private function accountService(): AccountService
    {
        return new AccountService(
            $this->users,
            $this->hasher,
            $this->audit,
            $this->clock,
            new FakeTransactionManager(),
        );
    }
}
