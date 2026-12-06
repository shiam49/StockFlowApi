<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\User;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * A token used to get a new access token without logging in again.
 *
 * Only its SHA-256 hash is stored in the database.
 * Each token has an expiration date and can be used only once.
 *
 * When used, the token is revoked and replaced with a new one
 * in the same family.
 *
 * A family contains all tokens from one login session.
 * Reusing an old token revokes the entire family for security.
 *
 * Plain PHP: the Doctrine mapping lives in
 * src/Infrastructure/Doctrine/Mapping/Makamay.StockFlow.Domain.User.RefreshToken.dcm.xml.
 */
final class RefreshToken
{
    private readonly string $id;

    private readonly User $user;

    private readonly string $familyId;

    private readonly string $tokenHash;

    private readonly DateTimeImmutable $expiresAt;

    private readonly DateTimeImmutable $createdAt;

    private ?DateTimeImmutable $revokedAt = null;

    /**
     * @param string $tokenHash SHA-256 of the token, as 64 lowercase hex characters
     *
     * @throws InvalidArgumentException for a malformed hash
     */
    public function __construct(
        RefreshTokenId $id,
        User $user,
        RefreshTokenId $familyId,
        string $tokenHash,
        DateTimeImmutable $expiresAt,
    ) {
        if (preg_match('/^[0-9a-f]{64}$/', $tokenHash) !== 1) {
            throw new InvalidArgumentException('The token hash must be 64 lowercase hex characters.');
        }

        $this->id = $id->value;
        $this->user = $user;
        $this->familyId = $familyId->value;
        $this->tokenHash = $tokenHash;
        $this->expiresAt = $expiresAt;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function id(): RefreshTokenId
    {
        return RefreshTokenId::fromString($this->id);
    }

    public function user(): User
    {
        return $this->user;
    }

    public function familyId(): RefreshTokenId
    {
        return RefreshTokenId::fromString($this->familyId);
    }

    public function tokenHash(): string
    {
        return $this->tokenHash;
    }

    public function expiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function revokedAt(): ?DateTimeImmutable
    {
        return $this->revokedAt;
    }

    public function isRevoked(): bool
    {
        return $this->revokedAt !== null;
    }

    public function isExpiredAt(DateTimeImmutable $moment): bool
    {
        return $this->expiresAt <= $moment;
    }

    /**
     * Makes the token unusable. Revoking it again keeps the first time.
     */
    public function revoke(DateTimeImmutable $moment): void
    {
        $this->revokedAt ??= $moment;
    }
}
