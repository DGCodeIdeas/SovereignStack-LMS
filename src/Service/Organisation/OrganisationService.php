<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Service\Organisation;

use SovereignStack\Lms\Model\Organisation\Entity\Membership;
use SovereignStack\Lms\Model\Organisation\Entity\Organisation;
use SovereignStack\Lms\Model\Organisation\Enum\MembershipStatus;
use SovereignStack\Lms\Model\Organisation\Exception\DuplicateMembershipException;
use SovereignStack\Lms\Model\Organisation\Exception\DuplicateOrganisationSlugException;
use SovereignStack\Lms\Model\Organisation\Exception\MembershipNotFoundException;
use SovereignStack\Lms\Model\Organisation\Exception\OrganisationNotFoundException;
use SovereignStack\Lms\Model\Organisation\ValueObject\OrganisationId;
use SovereignStack\Lms\Model\Shared\ValueObject\UserIdReference;
use SovereignStack\Lms\Organisation\Application\Command\AddMembershipCommand;
use SovereignStack\Lms\Organisation\Application\Command\CreateOrganisationCommand;
use SovereignStack\Lms\Organisation\Application\Command\EndMembershipCommand;
use SovereignStack\Lms\Organisation\Application\Query\ListOrganisationMembersQuery;
use SovereignStack\Lms\Repository\Organisation\MembershipRepositoryInterface;
use SovereignStack\Lms\Repository\Organisation\OrganisationRepositoryInterface;
use SovereignStack\Lms\Service\Organisation\Contract\PermissionCheckerInterface;
use SovereignStack\Lms\Shared\Application\Exception\ValidationException;
use SovereignStack\Lms\Support\Audit\AuditLoggerInterface;
use SovereignStack\Lms\Support\Clock\ClockInterface;
use SovereignStack\Lms\Support\Database\TransactionManagerInterface;
use SovereignStack\Lms\Support\Identifier\UuidGeneratorInterface;

final readonly class OrganisationService
{
    public function __construct(
        private PermissionCheckerInterface $permissions,
        private OrganisationRepositoryInterface $organisations,
        private MembershipRepositoryInterface $memberships,
        private AuditLoggerInterface $audit,
        private TransactionManagerInterface $transactions,
        private UuidGeneratorInterface $uuid,
        private ClockInterface $clock,
    ) {}

    public function create(CreateOrganisationCommand $command): OrganisationId
    {
        $this->permissions->require($command->actorUserId, 'user.manage');

        $slug = strtolower(trim($command->slug));

        if (null !== $this->organisations->findBySlug($slug)) {
            throw DuplicateOrganisationSlugException::forSlug($slug);
        }

        $organisation = $this->newOrganisation($command->name, $slug);

        $this->transactions->transactional(function () use ($organisation, $command): void {
            $this->organisations->save($organisation);
            $this->assignCreatorMembership($organisation, $command->actorUserId);

            $this->audit->record(
                'organisation.created',
                $command->actorUserId,
                $organisation->id()->value(),
                'organisation',
                $organisation->id()->value(),
                ['slug' => $organisation->slug()],
            );
        });

        return $organisation->id();
    }

    public function addMembership(AddMembershipCommand $command): void
    {
        $this->permissions->require($command->actorUserId, 'organisation.members.manage', $command->organisationId);

        $organisationId = $this->organisationId($command->organisationId);

        if (null === $this->organisations->findById($organisationId)) {
            throw OrganisationNotFoundException::forId($command->organisationId);
        }

        $userId = UserIdReference::fromString($command->userId);
        $existing = $this->memberships->findByOrganisationAndUser($organisationId, $userId);

        if (null !== $existing && MembershipStatus::ACTIVE === $existing->status()) {
            throw DuplicateMembershipException::forOrganisationAndUser($command->organisationId, $command->userId);
        }

        $membership = Membership::join(
            $existing?->id() ?? $this->uuid->generate(),
            $organisationId,
            $userId,
            $this->clock->now(),
        );

        $this->transactions->transactional(function () use ($command, $membership): void {
            $this->memberships->save($membership);

            $this->audit->record(
                'membership.added',
                $command->actorUserId,
                $command->organisationId,
                'membership',
                $membership->id(),
                ['user_id' => $command->userId],
            );
        });
    }

    public function endMembership(EndMembershipCommand $command): void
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

    /**
     * @return list<array{
     *     id: string,
     *     userId: string,
     *     status: string,
     *     joinedAt: null|string,
     *     endedAt: null|string
     * }>
     */
    public function listMembers(ListOrganisationMembersQuery $query): array
    {
        $this->permissions->require($query->actorUserId, 'organisation.members.view', $query->organisationId);

        try {
            $organisationId = OrganisationId::fromString($query->organisationId);
        } catch (\InvalidArgumentException) {
            throw OrganisationNotFoundException::forId($query->organisationId);
        }

        if (null === $this->organisations->findById($organisationId)) {
            throw OrganisationNotFoundException::forId($query->organisationId);
        }

        return array_map(
            static fn (Membership $membership): array => [
                'id' => $membership->id(),
                'userId' => $membership->userId(),
                'status' => $membership->status()->value,
                'joinedAt' => $membership->joinedAt()?->format(\DATE_ATOM),
                'endedAt' => $membership->endedAt()?->format(\DATE_ATOM),
            ],
            $this->memberships->listForOrganisation($organisationId),
        );
    }

    /**
     * @return array{
     *     organisations: list<Organisation>,
     *     memberCounts: array<string, int>
     * }
     */
    public function listForActor(string $actorId): array
    {
        $organisations = $this->organisations->listForUser(UserIdReference::fromString($actorId));
        $memberCounts = [];

        foreach ($organisations as $organisation) {
            $memberCounts[$organisation->id()->value()] = \count(
                $this->memberships->listForOrganisation($organisation->id()),
            );
        }

        return ['organisations' => $organisations, 'memberCounts' => $memberCounts];
    }

    /**
     * @return array{
     *     organisation: Organisation,
     *     members: list<array{
     *         id: string,
     *         userId: string,
     *         status: string,
     *         joinedAt: null|string,
     *         endedAt: null|string
     *     }>
     * }
     */
    public function organisationDetail(string $actorId, string $organisationId): array
    {
        $members = $this->listMembers(new ListOrganisationMembersQuery($actorId, $organisationId));
        $organisation = $this->findOrganisation($organisationId)
            ?? throw OrganisationNotFoundException::forId($organisationId);

        return ['organisation' => $organisation, 'members' => $members];
    }

    private function assignCreatorMembership(Organisation $organisation, string $actorUserId): void
    {
        $actor = UserIdReference::fromString($actorUserId);

        if (null !== $this->memberships->findByOrganisationAndUser($organisation->id(), $actor)) {
            return;
        }

        $this->memberships->save(Membership::join(
            $this->uuid->generate(),
            $organisation->id(),
            $actor,
            $this->clock->now(),
        ));
    }

    private function newOrganisation(string $name, string $slug): Organisation
    {
        try {
            return Organisation::create(
                OrganisationId::fromString($this->uuid->generate()),
                $name,
                $slug,
                $this->clock->now(),
            );
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withErrors(['organisation' => [$exception->getMessage()]]);
        }
    }

    private function findOrganisation(string $organisationId): ?Organisation
    {
        try {
            return $this->organisations->findById(OrganisationId::fromString($organisationId));
        } catch (\InvalidArgumentException) {
            return null;
        }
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
