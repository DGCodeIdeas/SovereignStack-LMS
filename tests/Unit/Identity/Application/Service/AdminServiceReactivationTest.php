<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Unit\Identity\Application\Service;

use PHPUnit\Framework\TestCase;
use SovereignStack\Lms\Identity\Application\Command\ReactivateUserCommand;
use SovereignStack\Lms\Model\Identity\Entity\User;
use SovereignStack\Lms\Model\Identity\Enum\UserStatus;
use SovereignStack\Lms\Model\Identity\ValueObject\Email;
use SovereignStack\Lms\Model\Identity\ValueObject\UserId;
use SovereignStack\Lms\Service\Admin\AdminService;
use SovereignStack\Lms\Tests\Support\Fakes\FakePermissionChecker;
use SovereignStack\Lms\Tests\Support\Fakes\FakeTransactionManager;
use SovereignStack\Lms\Tests\Support\Fakes\FakeUserOrganisations;
use SovereignStack\Lms\Tests\Support\Fakes\FixedClock;
use SovereignStack\Lms\Tests\Support\Fakes\InMemoryRoleRepository;
use SovereignStack\Lms\Tests\Support\Fakes\InMemoryUserProfileRepository;
use SovereignStack\Lms\Tests\Support\Fakes\InMemoryUserRepository;
use SovereignStack\Lms\Tests\Support\Fakes\RecordingAuditLogger;

/**
 * @internal
 *
 * @coversNothing
 */
final class AdminServiceReactivationTest extends TestCase
{
    private const ACTOR = '01900000-0000-7000-8000-000000000901';
    private const TARGET = '01900000-0000-7000-8000-000000000902';

    public function testReactivatesSuspendedUserAndClearsLockout(): void
    {
        $clock = new FixedClock(new \DateTimeImmutable('2026-11-18T00:00:00+00:00'));
        $users = new InMemoryUserRepository();
        $audit = new RecordingAuditLogger();
        $userId = UserId::fromString(self::TARGET);
        $user = User::register($userId, Email::fromString('reactivate@example.com'), 'hash', $clock->now());
        $user->verifyEmail($clock->now());
        $user->recordFailedLogin($clock->now(), 1, 15);
        $user->suspend($clock->now());
        $users->save($user);

        $handler = new AdminService(
            new FakePermissionChecker([]),
            $users,
            new InMemoryUserProfileRepository(),
            new InMemoryRoleRepository(),
            new FakeUserOrganisations(),
            $audit,
            new FakeTransactionManager(),
            $clock,
        );

        $handler->reactivateUser(new ReactivateUserCommand(self::ACTOR, self::TARGET));

        $reloaded = $users->findById($userId);
        self::assertNotNull($reloaded);
        self::assertSame(UserStatus::ACTIVE, $reloaded->status());
        self::assertTrue($reloaded->canAuthenticate($clock->now()));
        self::assertTrue($audit->hasEvent('user.reactivated'));
    }

    public function testReactivatingActiveLockedUserClearsLockout(): void
    {
        $clock = new FixedClock(new \DateTimeImmutable('2026-11-18T00:00:00+00:00'));
        $users = new InMemoryUserRepository();
        $audit = new RecordingAuditLogger();
        $userId = UserId::fromString(self::TARGET);
        $user = User::register($userId, Email::fromString('locked@example.com'), 'hash', $clock->now());
        $user->verifyEmail($clock->now());
        $user->recordFailedLogin($clock->now(), 1, 15);
        $users->save($user);

        self::assertFalse($user->canAuthenticate($clock->now()));

        $handler = new AdminService(
            new FakePermissionChecker([]),
            $users,
            new InMemoryUserProfileRepository(),
            new InMemoryRoleRepository(),
            new FakeUserOrganisations(),
            $audit,
            new FakeTransactionManager(),
            $clock,
        );

        $handler->reactivateUser(new ReactivateUserCommand(self::ACTOR, self::TARGET));

        $reloaded = $users->findById($userId);
        self::assertNotNull($reloaded);
        self::assertTrue($reloaded->canAuthenticate($clock->now()));
        self::assertSame(0, $reloaded->failedLoginCount());
        self::assertNull($reloaded->lockedUntil());
        self::assertSame(['user.reactivated'], $audit->eventTypes());
    }

    public function testReactivatingActiveUserIsNoOpWithoutAudit(): void
    {
        $clock = new FixedClock(new \DateTimeImmutable('2026-11-18T00:00:00+00:00'));
        $users = new InMemoryUserRepository();
        $audit = new RecordingAuditLogger();
        $userId = UserId::fromString(self::TARGET);
        $user = User::register($userId, Email::fromString('active@example.com'), 'hash', $clock->now());
        $user->verifyEmail($clock->now());
        $users->save($user);

        $handler = new AdminService(
            new FakePermissionChecker([]),
            $users,
            new InMemoryUserProfileRepository(),
            new InMemoryRoleRepository(),
            new FakeUserOrganisations(),
            $audit,
            new FakeTransactionManager(),
            $clock,
        );

        $changed = $handler->reactivateUser(new ReactivateUserCommand(self::ACTOR, self::TARGET));

        self::assertFalse($changed);
        self::assertSame([], $audit->records);
        self::assertSame($clock->now(), $users->findById($userId)?->updatedAt());
    }
}
