<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Tests\Unit\Identity\Application\Service;

use PHPUnit\Framework\TestCase;
use SovereignStack\Lms\Identity\Application\Command\RevokeRoleCommand;
use SovereignStack\Lms\Model\Identity\Entity\User;
use SovereignStack\Lms\Model\Identity\Exception\LastPlatformAdministratorException;
use SovereignStack\Lms\Model\Identity\Exception\UserNotFoundException;
use SovereignStack\Lms\Model\Identity\ValueObject\Email;
use SovereignStack\Lms\Model\Identity\ValueObject\RoleIdentifier;
use SovereignStack\Lms\Model\Identity\ValueObject\UserId;
use SovereignStack\Lms\Model\Shared\ValueObject\OrganisationIdReference;
use SovereignStack\Lms\Service\Admin\AdminService;
use SovereignStack\Lms\Shared\Application\Exception\ForbiddenException;
use SovereignStack\Lms\Shared\Application\Exception\ValidationException;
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
final class AdminServiceRoleTest extends TestCase
{
    private const ACTOR = '01900000-0000-7000-8000-000000000900';
    private const TARGET = '01900000-0000-7000-8000-000000000001';
    private const ORGANISATION = '01900000-0000-7000-8000-000000000100';

    private FixedClock $clock;
    private InMemoryUserRepository $users;
    private InMemoryRoleRepository $roles;
    private RecordingAuditLogger $audit;
    private UserId $targetId;

    protected function setUp(): void
    {
        $this->clock = new FixedClock(new \DateTimeImmutable('2026-11-17T10:00:00+00:00'));
        $this->users = new InMemoryUserRepository();
        $this->roles = new InMemoryRoleRepository();
        $this->audit = new RecordingAuditLogger();
        $this->targetId = UserId::fromString(self::TARGET);

        $user = User::register(
            $this->targetId,
            Email::fromString('jane@example.com'),
            'hashed:correct-horse-battery',
            $this->clock->now(),
        );
        $user->verifyEmail($this->clock->now());
        $this->users->save($user);
    }

    public function testRevokesGlobalRoleAndAudits(): void
    {
        $this->roles->assign(
            $this->targetId,
            RoleIdentifier::fromString(RoleIdentifier::LMS_LEARNER),
            null,
            null,
            $this->clock->now(),
        );

        $this->handler()->revokeRole(new RevokeRoleCommand(self::ACTOR, self::TARGET, RoleIdentifier::LMS_LEARNER, null));

        self::assertCount(0, $this->roles->assignments);
        self::assertTrue($this->audit->hasEvent('user.role_revoked'));
        self::assertSame(['role' => 'lms:learner', 'organisation_id' => null], $this->audit->records[0]['data']);
    }

    public function testRevokesOrganisationScopedRoleOnly(): void
    {
        $organisation = OrganisationIdReference::fromString(self::ORGANISATION);
        $role = RoleIdentifier::fromString(RoleIdentifier::LMS_INSTRUCTOR);

        $this->roles->assign($this->targetId, $role, null, null, $this->clock->now());
        $this->roles->assign($this->targetId, $role, $organisation, null, $this->clock->now());

        $this->handler()->revokeRole(new RevokeRoleCommand(self::ACTOR, self::TARGET, RoleIdentifier::LMS_INSTRUCTOR, self::ORGANISATION));

        self::assertCount(1, $this->roles->assignments);
        self::assertNull($this->roles->assignments[0]['organisationId']);
    }

    public function testRevokeIsIdempotentWhenAssignmentMissing(): void
    {
        $handler = $this->handler();
        $command = new RevokeRoleCommand(self::ACTOR, self::TARGET, RoleIdentifier::LMS_LEARNER, null);

        $handler->revokeRole($command);
        $handler->revokeRole($command);

        self::assertCount(0, $this->roles->assignments);
        self::assertSame([], $this->audit->records);
    }

    public function testRevokingLastPlatformAdministratorIsBlocked(): void
    {
        $this->roles->assign(
            $this->targetId,
            RoleIdentifier::fromString(RoleIdentifier::PLATFORM_ADMIN),
            null,
            null,
            $this->clock->now(),
        );

        $this->expectException(LastPlatformAdministratorException::class);

        $this->handler()->revokeRole(new RevokeRoleCommand(self::ACTOR, self::TARGET, RoleIdentifier::PLATFORM_ADMIN, null));
    }

    public function testRevokingPlatformAdminFromInactiveAccountIsAllowed(): void
    {
        $this->roles->assign(
            $this->targetId,
            RoleIdentifier::fromString(RoleIdentifier::PLATFORM_ADMIN),
            null,
            null,
            $this->clock->now(),
        );

        $user = $this->users->findById($this->targetId);
        self::assertNotNull($user);
        $user->suspend($this->clock->now());
        $this->users->save($user);

        $this->handler()->revokeRole(new RevokeRoleCommand(self::ACTOR, self::TARGET, RoleIdentifier::PLATFORM_ADMIN, null));

        self::assertCount(0, $this->roles->assignments);
        self::assertTrue($this->audit->hasEvent('user.role_revoked'));
    }

    public function testPlatformAdministratorRemainsWhenRevokeIsBlocked(): void
    {
        $this->roles->assign(
            $this->targetId,
            RoleIdentifier::fromString(RoleIdentifier::PLATFORM_ADMIN),
            null,
            null,
            $this->clock->now(),
        );

        try {
            $this->handler()->revokeRole(new RevokeRoleCommand(self::ACTOR, self::TARGET, RoleIdentifier::PLATFORM_ADMIN, null));
        } catch (LastPlatformAdministratorException) {
        }

        self::assertCount(1, $this->roles->assignments);
    }

    public function testRevokeRequiresAssignPermission(): void
    {
        $handler = $this->handler(new FakePermissionChecker(['user.roles.assign']));

        $this->expectException(ForbiddenException::class);

        $handler->revokeRole(new RevokeRoleCommand(self::ACTOR, self::TARGET, RoleIdentifier::LMS_LEARNER, null));
    }

    public function testInvalidRoleCodeIsRejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->handler()->revokeRole(new RevokeRoleCommand(self::ACTOR, self::TARGET, 'not a role', null));
    }

    public function testInvalidOrganisationIdIsRejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->handler()->revokeRole(new RevokeRoleCommand(self::ACTOR, self::TARGET, RoleIdentifier::LMS_LEARNER, '  '));
    }

    public function testUnknownTargetIsRejected(): void
    {
        $this->expectException(UserNotFoundException::class);

        $this->handler()->revokeRole(new RevokeRoleCommand(
            self::ACTOR,
            '01900000-0000-7000-8000-0000000000ff',
            RoleIdentifier::LMS_LEARNER,
            null,
        ));
    }

    private function handler(?FakePermissionChecker $permissions = null): AdminService
    {
        return new AdminService(
            $permissions ?? new FakePermissionChecker(),
            $this->users,
            new InMemoryUserProfileRepository(),
            $this->roles,
            new FakeUserOrganisations(),
            $this->audit,
            new FakeTransactionManager(),
            $this->clock,
        );
    }
}
