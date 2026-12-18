<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Organisation\Application\Handler;

use SovereignStack\Lms\Model\Organisation\Exception\MembershipNotFoundException;
use SovereignStack\Lms\Model\Organisation\Exception\OrganisationNotFoundException;
use SovereignStack\Lms\Model\Organisation\ValueObject\OrganisationId;
use SovereignStack\Lms\Model\Shared\ValueObject\UserIdReference;
use SovereignStack\Lms\Organisation\Application\Command\EndMembershipCommand;
use SovereignStack\Lms\Organisation\Application\Contract\PermissionCheckerInterface;
use SovereignStack\Lms\Repository\Organisation\MembershipRepositoryInterface;
use SovereignStack\Lms\Support\Audit\AuditLoggerInterface;
use SovereignStack\Lms\Support\Clock\ClockInterface;
use SovereignStack\Lms\Support\Database\TransactionManagerInterface;

final readonly class EndMembershipHandler
{
    public function __construct(
        private PermissionCheckerInterface $permissions,
        private MembershipRepositoryInterface $memberships,
        private AuditLoggerInterface $audit,
        private ClockInterface $clock,
        private TransactionManagerInterface $transactions,
    ) {}

    public function __invoke(EndMembershipCommand $command): void
    {
        $this->permissions->require($command->actorUserId, 'organisation.members.manage', $command->organisationId);

        $organisationId = $this->organisationId($command->organisationId);
        $membership = $this->memberships->findByOrganisationAndUser(
            $organisationId,
            UserIdReference::fromString($command->userId),
        ) ?? throw MembershipNotFoundException::forOrganisationAndUser($command->organisationId, $command->userId);

        $this->transactions->transactional(function () use ($command, $membership): void {
            $membership->end($this->clock->now());
            $this->memberships->save($membership);

            $this->audit->record(
                'membership.ended',
                $command->actorUserId,
                $command->organisationId,
                'membership',
                $membership->id(),
                ['user_id' => $command->userId],
            );
        });
    }

    private function organisationId(string $value): OrganisationId
    {
        try {
            return OrganisationId::fromString($value);
        } catch (\InvalidArgumentException) {
            throw OrganisationNotFoundException::forId($value);
        }
    }
}
