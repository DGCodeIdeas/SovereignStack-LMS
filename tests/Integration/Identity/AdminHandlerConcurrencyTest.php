<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Integration\Identity;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use SovereignStack\Lms\Identity\Application\Command\RevokeRoleCommand;
use SovereignStack\Lms\Identity\Application\Command\SuspendUserCommand;
use SovereignStack\Lms\Identity\Application\Handler\RevokeRoleHandler;
use SovereignStack\Lms\Identity\Application\Handler\SuspendUserHandler;
use SovereignStack\Lms\Identity\Domain\Entity\User;
use SovereignStack\Lms\Identity\Domain\Exception\LastPlatformAdministratorException;
use SovereignStack\Lms\Identity\Domain\ValueObject\Email;
use SovereignStack\Lms\Identity\Domain\ValueObject\RoleIdentifier;
use SovereignStack\Lms\Identity\Domain\ValueObject\UserId;
use SovereignStack\Lms\Identity\Infrastructure\Persistence\DBALRoleRepository;
use SovereignStack\Lms\Identity\Infrastructure\Persistence\DBALUserRepository;
use SovereignStack\Lms\Shared\Infrastructure\Clock\SystemClock;
use SovereignStack\Lms\Shared\Infrastructure\Persistence\DbalTransactionManager;
use SovereignStack\Lms\Shared\Infrastructure\Uuid\SymfonyUidUuidGenerator;
use SovereignStack\Lms\Tests\Integration\DatabaseIntegrationTestCase;
use SovereignStack\Lms\Tests\Support\Fakes\FakePermissionChecker;
use SovereignStack\Lms\Tests\Support\Fakes\RecordingAuditLogger;

/**
 * @internal
 *
 * @coversNothing
 */
final class AdminHandlerConcurrencyTest extends DatabaseIntegrationTestCase
{
    private const ADMIN_A = '01900000-0000-7000-8000-00000000a001';
    private const ADMIN_B = '01900000-0000-7000-8000-00000000a002';
    private const BARRIER = '/tmp/sovereignstack-lms-admin-concurrency.go';

    public function testConcurrentRevokeAndSuspendCannotRemoveEveryActivePlatformAdmin(): void
    {
        if (!\function_exists('pcntl_fork')) {
            self::markTestSkipped('pcntl is required for the handler-level concurrency test.');
        }

        $parent = null;
        $check = null;
        $pid = -1;
        $exitCode = 1;
        $activeAdmins = 0;

        try {
            $this->truncate('user_roles', 'users', 'user_profiles', 'user_tokens', 'organisation_memberships');
            $this->connection()->close();

            $setup = $this->newConnection();
            $this->seedPlatformAdmins($setup);
            $setup->close();

            @unlink(self::BARRIER);

            $parent = $this->newConnection();
            $parent->beginTransaction();
            $parent->fetchOne(
                'SELECT id FROM roles WHERE code = :code FOR UPDATE',
                ['code' => 'platform:admin'],
            );

            $pid = pcntl_fork();
            self::assertNotSame(-1, $pid);

            if (0 === $pid) {
                $child = null;

                try {
                    $deadline = microtime(true) + 5.0;

                    while (!file_exists(self::BARRIER) && microtime(true) < $deadline) {
                        usleep(10000);
                    }

                    if (!file_exists(self::BARRIER)) {
                        fwrite(\STDERR, "concurrency barrier was not created\n");

                        exit(1);
                    }

                    $child = $this->newConnection();
                    $this->suspendHandler($child)(new SuspendUserCommand(self::ADMIN_B, self::ADMIN_A));
                } catch (LastPlatformAdministratorException) {
                    // Expected when the competing revocation wins the role lock.
                } catch (\Throwable $exception) {
                    fwrite(\STDERR, $exception->getMessage().PHP_EOL);

                    exit(1);
                } finally {
                    if (isset($child) && $child->isTransactionActive()) {
                        $child->rollBack();
                    }

                    $child?->close();
                }

                exit(0);
            }

            touch(self::BARRIER);
            usleep(100000);

            try {
                $this->revokeHandler($parent)(new RevokeRoleCommand(
                    self::ADMIN_A,
                    self::ADMIN_B,
                    RoleIdentifier::PLATFORM_ADMIN,
                    null,
                ));
            } catch (LastPlatformAdministratorException) {
                // Expected when the competing suspension wins the role lock.
            }

            $parent->commit();
            pcntl_waitpid($pid, $status);
            $pid = -1;
            $exitCode = pcntl_wexitstatus($status);

            $check = $this->newConnection();
            $activeAdmins = $check->fetchOne(
                'SELECT COUNT(DISTINCT ur.user_id) FROM user_roles ur'
                .' INNER JOIN roles r ON r.id = ur.role_id'
                .' INNER JOIN users u ON u.id = ur.user_id'
                ." WHERE r.code = 'platform:admin' AND u.status = 'active'"
            );
            $check->close();
        } finally {
            if ($pid > 0) {
                pcntl_waitpid($pid, $status);
            }

            if (isset($parent) && $parent->isTransactionActive()) {
                $parent->rollBack();
            }

            $parent?->close();
            @unlink(self::BARRIER);
            $this->truncate('user_roles', 'users', 'user_profiles', 'user_tokens', 'organisation_memberships');
        }

        self::assertSame(0, $exitCode);
        self::assertSame(1, self::asInt($activeAdmins));
    }

    protected static function asInt(mixed $value): int
    {
        if (!\is_numeric($value)) {
            throw new \UnexpectedValueException('Expected a numeric value.');
        }

        return (int) $value;
    }

    private function seedPlatformAdmins(Connection $connection): void
    {
        $users = new DBALUserRepository($connection);
        $roles = new DBALRoleRepository($connection, new SymfonyUidUuidGenerator());
        $now = new \DateTimeImmutable('2026-11-18T00:00:00+00:00');

        foreach ([self::ADMIN_A, self::ADMIN_B] as $id) {
            $userId = UserId::fromString($id);
            $user = User::register(
                $userId,
                Email::fromString($id.'@example.com'),
                'hash',
                $now,
            );
            $user->verifyEmail($now);
            $users->save($user);
            $roles->assign($userId, RoleIdentifier::fromString(RoleIdentifier::PLATFORM_ADMIN), null, null, $now);
        }
    }

    private function newConnection(): Connection
    {
        $url = $_SERVER['DATABASE_URL'] ?? $_ENV['DATABASE_URL'] ?? getenv('DATABASE_URL');
        self::assertIsString($url);
        self::assertNotSame('', $url);

        return DriverManager::getConnection((new DsnParser(['mysql' => 'pdo_mysql']))->parse($url));
    }

    private function suspendHandler(Connection $connection): SuspendUserHandler
    {
        return new SuspendUserHandler(
            new FakePermissionChecker([]),
            new DBALUserRepository($connection),
            new DBALRoleRepository($connection, new SymfonyUidUuidGenerator()),
            new RecordingAuditLogger(),
            new DbalTransactionManager($connection),
            new SystemClock(),
        );
    }

    private function revokeHandler(Connection $connection): RevokeRoleHandler
    {
        return new RevokeRoleHandler(
            new FakePermissionChecker([]),
            new DBALUserRepository($connection),
            new DBALRoleRepository($connection, new SymfonyUidUuidGenerator()),
            new RecordingAuditLogger(),
            new DbalTransactionManager($connection),
        );
    }
}
