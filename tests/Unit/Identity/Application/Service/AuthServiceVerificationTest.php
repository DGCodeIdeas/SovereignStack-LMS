<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Unit\Identity\Application\Service;

use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use SovereignStack\Lms\Model\Identity\Entity\User;
use SovereignStack\Lms\Model\Identity\Enum\TokenPurpose;
use SovereignStack\Lms\Model\Identity\Enum\UserStatus;
use SovereignStack\Lms\Model\Identity\Exception\TokenInvalidException;
use SovereignStack\Lms\Model\Identity\ValueObject\Email;
use SovereignStack\Lms\Model\Identity\ValueObject\UserId;
use SovereignStack\Lms\Service\Identity\AuthService;
use SovereignStack\Lms\Service\Identity\Command\VerifyEmailCommand;
use SovereignStack\Lms\Service\Identity\UserTokenService;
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
use SovereignStack\Lms\Tests\Support\Fakes\SequentialUuidGenerator;

/**
 * @internal
 *
 * @coversNothing
 */
final class AuthServiceVerificationTest extends TestCase
{
    private FixedClock $clock;
    private InMemoryUserRepository $users;
    private InMemoryUserTokenRepository $tokens;
    private UserTokenService $tokenService;
    private RecordingAuditLogger $audit;
    private FakeTransactionManager $transactions;
    private UserId $userId;

    protected function setUp(): void
    {
        $this->clock = new FixedClock(new \DateTimeImmutable('2026-11-14T10:00:00+00:00'));
        $this->users = new InMemoryUserRepository();
        $this->tokens = new InMemoryUserTokenRepository();
        $this->audit = new RecordingAuditLogger();
        $this->transactions = new FakeTransactionManager();
        $this->tokenService = new UserTokenService($this->tokens, new FakeTokenGenerator(), new SequentialUuidGenerator(), $this->clock);

        $this->userId = UserId::fromString('01900000-0000-7000-8000-000000000001');
        $this->users->save(User::register(
            $this->userId,
            Email::fromString('jane@example.com'),
            'hashed:correct-horse-battery',
            $this->clock->now(),
        ));
    }

    public function testVerificationActivatesUserAndAudits(): void
    {
        $rawToken = $this->tokenService->issue($this->userId, TokenPurpose::EMAIL_VERIFICATION);
        $handler = $this->authService();

        $handler->verifyEmail(new VerifyEmailCommand($rawToken));

        $user = $this->users->findById($this->userId);
        self::assertNotNull($user);
        self::assertSame(UserStatus::ACTIVE, $user->status());
        self::assertNotNull($user->emailVerifiedAt());
        self::assertTrue($this->audit->hasEvent('user.email_verified'));
        self::assertSame(1, $this->transactions->calls);
    }

    public function testInvalidTokenIsRejected(): void
    {
        $handler = $this->authService();

        $this->expectException(TokenInvalidException::class);

        $handler->verifyEmail(new VerifyEmailCommand('not-a-real-token'));
    }

    private function authService(): AuthService
    {
        return new AuthService(
            $this->users,
            new InMemoryUserProfileRepository(),
            new FakePasswordHasher(),
            $this->tokenService,
            new RecordingAccountMailer(),
            $this->audit,
            $this->transactions,
            new SequentialUuidGenerator(),
            $this->clock,
            new InMemoryRoleRepository(),
            new NullLogger(),
        );
    }
}
