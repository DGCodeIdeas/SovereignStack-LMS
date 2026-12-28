<?php

declare(strict_types=1);

namespace SovereignStack\Lms\Repository\Identity;

use Doctrine\DBAL\Connection;
use SovereignStack\Lms\Model\Identity\Entity\UserToken;
use SovereignStack\Lms\Model\Identity\Enum\TokenPurpose;
use SovereignStack\Lms\Model\Identity\Exception\TokenInvalidException;
use SovereignStack\Lms\Model\Identity\ValueObject\UserId;
use SovereignStack\Lms\Support\Clock\ClockInterface;
use SovereignStack\Lms\Support\Database\DatabaseValue;
use SovereignStack\Lms\Support\Database\DateTimeCodec;

final readonly class DBALUserTokenRepository implements UserTokenRepositoryInterface
{
    public function __construct(
        private Connection $connection,
        private ClockInterface $clock,
    ) {}

    public function replaceActiveForPurpose(UserId $userId, TokenPurpose $purpose, UserToken $token): void
    {
        $now = DateTimeCodec::toDatabase($this->clock->now());

        $this->connection->transactional(function (Connection $connection) use ($userId, $purpose, $token, $now): void {
            $connection->executeStatement(
                'UPDATE user_tokens SET consumed_at = :now WHERE user_id = :user_id AND purpose = :purpose AND consumed_at IS NULL',
                [
                    'now' => $now,
                    'user_id' => $userId->value(),
                    'purpose' => $purpose->value,
                ],
            );

            $connection->insert('user_tokens', [
                'id' => $token->id(),
                'user_id' => $token->userId()->value(),
                'purpose' => $token->purpose()->value,
                'token_hash' => $token->tokenHash(),
                'expires_at' => DateTimeCodec::toDatabase($token->expiresAt()),
                'consumed_at' => DateTimeCodec::toDatabaseNullable($token->consumedAt()),
                'created_at' => DateTimeCodec::toDatabase($token->createdAt()),
            ]);
        });
    }

    public function findByHash(string $tokenHash): ?UserToken
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM user_tokens WHERE token_hash = :token_hash',
            ['token_hash' => $tokenHash],
        );

        if (false === $row) {
            return null;
        }

        return UserToken::restore(
            DatabaseValue::string($row, 'id'),
            UserId::fromString(DatabaseValue::string($row, 'user_id')),
            TokenPurpose::from(DatabaseValue::string($row, 'purpose')),
            DatabaseValue::string($row, 'token_hash'),
            DateTimeCodec::fromDatabase(DatabaseValue::string($row, 'expires_at')),
            DateTimeCodec::fromDatabaseNullable(DatabaseValue::nullableString($row, 'consumed_at')),
            DateTimeCodec::fromDatabase(DatabaseValue::string($row, 'created_at')),
        );
    }

    public function markConsumed(UserToken $token): void
    {
        $consumedAt = DateTimeCodec::toDatabaseNullable($token->consumedAt());

        if (null === $consumedAt) {
            throw new \LogicException(sprintf(
                'Token "%s" must be marked consumed in memory before its consumption can be persisted.',
                $token->id(),
            ));
        }

        // The "consumed_at IS NULL" guard makes the update atomic: if another
        // request consumes the same token between our read and this write, the
        // statement matches no rows and we must not report success.
        $updated = $this->connection->executeStatement(
            'UPDATE user_tokens SET consumed_at = :consumed_at WHERE id = :id AND consumed_at IS NULL',
            [
                'consumed_at' => $consumedAt,
                'id' => $token->id(),
            ],
        );

        if (1 !== $updated) {
            throw TokenInvalidException::alreadyConsumed();
        }
    }

    public function deleteExpired(\DateTimeImmutable $before): int
    {
        return (int) $this->connection->executeStatement(
            'DELETE FROM user_tokens WHERE expires_at < :before AND consumed_at IS NULL',
            ['before' => DateTimeCodec::toDatabase($before)],
        );
    }
}
