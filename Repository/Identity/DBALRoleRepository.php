<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Repository\Identity;

use Doctrine\DBAL\Connection;
use SovereignStack\Lms\Model\Identity\Exception\RoleNotFoundException;
use SovereignStack\Lms\Model\Identity\ValueObject\PermissionCode;
use SovereignStack\Lms\Model\Identity\ValueObject\RoleIdentifier;
use SovereignStack\Lms\Model\Identity\ValueObject\UserId;
use SovereignStack\Lms\Model\Shared\ValueObject\OrganisationIdInterface;
use SovereignStack\Lms\Support\Database\DatabaseValue;
use SovereignStack\Lms\Support\Database\DateTimeCodec;
use SovereignStack\Lms\Support\Identifier\UuidGeneratorInterface;

final readonly class DBALRoleRepository implements RoleRepositoryInterface
{
    public function __construct(
        private Connection $connection,
        private UuidGeneratorInterface $uuid,
    ) {}

    public function findIdByCode(RoleIdentifier $role): ?string
    {
        $id = $this->connection->fetchOne(
            'SELECT id FROM roles WHERE code = :code',
            ['code' => $role->value()],
        );

        return \is_string($id) ? $id : null;
    }

    public function lockRole(RoleIdentifier $role): ?string
    {
        $id = $this->connection->fetchOne(
            'SELECT id FROM roles WHERE code = :code FOR UPDATE',
            ['code' => $role->value()],
        );

        return \is_string($id) ? $id : null;
    }

    public function rolesForUser(UserId $userId, ?OrganisationIdInterface $organisationId = null): array
    {
        $sql = 'SELECT DISTINCT r.code FROM user_roles ur INNER JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = :user_id';
        $params = ['user_id' => $userId->value()];

        if (null === $organisationId) {
            $sql .= ' AND ur.organisation_id IS NULL';
        } else {
            $sql .= ' AND (ur.organisation_id IS NULL OR (ur.organisation_id = :organisation_id AND EXISTS ('
                .'SELECT 1 FROM organisation_memberships m'
                .' WHERE m.organisation_id = ur.organisation_id'
                .' AND m.user_id = ur.user_id'
                .' AND m.status = :active_membership_status)))';
            $params['organisation_id'] = $organisationId->value();
            $params['active_membership_status'] = 'active';
        }

        $sql .= ' ORDER BY r.code';

        /** @var list<string> $codes */
        $codes = $this->connection->fetchFirstColumn($sql, $params);

        return array_map(static fn (string $code): RoleIdentifier => RoleIdentifier::fromString($code), $codes);
    }

    public function permissionsForUser(UserId $userId, ?OrganisationIdInterface $organisationId = null): array
    {
        $sql = 'SELECT DISTINCT p.code FROM user_roles ur'
            .' INNER JOIN role_permissions rp ON rp.role_id = ur.role_id'
            .' INNER JOIN permissions p ON p.id = rp.permission_id'
            .' WHERE ur.user_id = :user_id';
        $params = ['user_id' => $userId->value()];

        if (null === $organisationId) {
            $sql .= ' AND ur.organisation_id IS NULL';
        } else {
            $sql .= ' AND (ur.organisation_id IS NULL OR (ur.organisation_id = :organisation_id AND EXISTS ('
                .'SELECT 1 FROM organisation_memberships m'
                .' WHERE m.organisation_id = ur.organisation_id'
                .' AND m.user_id = ur.user_id'
                .' AND m.status = :active_membership_status)))';
            $params['organisation_id'] = $organisationId->value();
            $params['active_membership_status'] = 'active';
        }

        $sql .= ' ORDER BY p.code';

        /** @var list<string> $codes */
        $codes = $this->connection->fetchFirstColumn($sql, $params);

        return array_map(static fn (string $code): PermissionCode => PermissionCode::fromString($code), $codes);
    }

    public function assign(
        UserId $userId,
        RoleIdentifier $role,
        ?OrganisationIdInterface $organisationId,
        ?UserId $assignedBy,
        \DateTimeImmutable $assignedAt,
    ): bool {
        $roleId = $this->findIdByCode($role) ?? throw RoleNotFoundException::forCode($role->value());

        $organisationValue = $organisationId?->value();
        $params = [
            'user_id' => $userId->value(),
            'role_id' => $roleId,
        ];

        if (null === $organisationValue) {
            $sql = 'SELECT 1 FROM user_roles WHERE user_id = :user_id AND role_id = :role_id AND organisation_id IS NULL';
        } else {
            $sql = 'SELECT 1 FROM user_roles WHERE user_id = :user_id AND role_id = :role_id AND organisation_id = :organisation_id';
            $params['organisation_id'] = $organisationValue;
        }

        if (false !== $this->connection->fetchOne($sql, $params)) {
            return false;
        }

        $this->connection->insert('user_roles', [
            'id' => $this->uuid->generate(),
            'user_id' => $userId->value(),
            'role_id' => $roleId,
            'organisation_id' => $organisationValue,
            'assigned_by' => $assignedBy?->value(),
            'assigned_at' => DateTimeCodec::toDatabase($assignedAt),
        ]);

        return true;
    }

    public function listAll(): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT code, name, description FROM roles ORDER BY code',
        );

        return array_map(
            static fn (array $row): array => [
                'code' => DatabaseValue::string($row, 'code'),
                'name' => DatabaseValue::string($row, 'name'),
                'description' => DatabaseValue::nullableString($row, 'description'),
            ],
            $rows,
        );
    }

    public function assignmentsForUser(UserId $userId): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT r.code AS role_code, r.name AS role_name, ur.organisation_id, ur.assigned_at'
            .' FROM user_roles ur'
            .' INNER JOIN roles r ON r.id = ur.role_id'
            .' WHERE ur.user_id = :user_id'
            .' ORDER BY r.code, ur.assigned_at',
            ['user_id' => $userId->value()],
        );

        return array_map(
            static fn (array $row): array => [
                'roleCode' => DatabaseValue::string($row, 'role_code'),
                'roleName' => DatabaseValue::string($row, 'role_name'),
                'organisationId' => DatabaseValue::nullableString($row, 'organisation_id'),
                'assignedAt' => DateTimeCodec::fromDatabase(DatabaseValue::string($row, 'assigned_at'))->format('Y-m-d\TH:i:s.uP'),
            ],
            $rows,
        );
    }

    public function revoke(
        UserId $userId,
        RoleIdentifier $role,
        ?OrganisationIdInterface $organisationId,
    ): void {
        $roleId = $this->findIdByCode($role);

        if (null === $roleId) {
            return;
        }

        $params = [
            'user_id' => $userId->value(),
            'role_id' => $roleId,
        ];
        $sql = 'DELETE FROM user_roles WHERE user_id = :user_id AND role_id = :role_id';

        if (null === $organisationId) {
            $sql .= ' AND organisation_id IS NULL';
        } else {
            $sql .= ' AND organisation_id = :organisation_id';
            $params['organisation_id'] = $organisationId->value();
        }

        $this->connection->executeStatement($sql, $params);
    }

    public function countActiveUsersWithRole(
        RoleIdentifier $role,
        ?OrganisationIdInterface $organisationId = null,
    ): int {
        $sql = 'SELECT COUNT(DISTINCT ur.user_id) FROM user_roles ur'
            .' INNER JOIN roles r ON r.id = ur.role_id'
            .' INNER JOIN users u ON u.id = ur.user_id'
            .' WHERE r.code = :code AND u.status = :active';
        $params = ['code' => $role->value(), 'active' => 'active'];

        if (null === $organisationId) {
            $sql .= ' AND ur.organisation_id IS NULL';
        } else {
            $sql .= ' AND ur.organisation_id = :organisation_id';
            $params['organisation_id'] = $organisationId->value();
        }

        $count = $this->connection->fetchOne($sql, $params);

        return \is_numeric($count) ? (int) $count : 0;
    }

    public function countUsersWithRole(
        RoleIdentifier $role,
        ?OrganisationIdInterface $organisationId = null,
    ): int {
        $sql = 'SELECT COUNT(DISTINCT ur.user_id) FROM user_roles ur'
            .' INNER JOIN roles r ON r.id = ur.role_id'
            .' WHERE r.code = :code';
        $params = ['code' => $role->value()];

        if (null === $organisationId) {
            $sql .= ' AND ur.organisation_id IS NULL';
        } else {
            $sql .= ' AND ur.organisation_id = :organisation_id';
            $params['organisation_id'] = $organisationId->value();
        }

        $count = $this->connection->fetchOne($sql, $params);

        return \is_numeric($count) ? (int) $count : 0;
    }
}
