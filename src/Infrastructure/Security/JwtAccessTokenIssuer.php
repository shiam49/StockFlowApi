<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Security;

use DateTimeImmutable;
use Lcobucci\JWT\Configuration;
use Makamay\StockFlow\Application\User\AccessToken;
use Makamay\StockFlow\Application\User\AccessTokenIssuerInterface;
use Makamay\StockFlow\Domain\User\User;

/**
 * Creates JWT access tokens signed with HS256 using JWT_SECRET.
 * Includes user ID, role, issuer, and issue/expiry times.
 * Tokens cannot be revoked, so they have a short lifetime.
 */
final readonly class JwtAccessTokenIssuer implements AccessTokenIssuerInterface
{
    public const string ISSUER = 'stockflow';

    /**
     * @param positive-int $ttlSeconds
     */
    public function __construct(
        private Configuration $jwt,
        private int $ttlSeconds,
    ) {}

    public function issue(User $user): AccessToken
    {
        // Whole seconds: with microseconds the library writes iat and exp as decimals.
        $issuedAt = time();

        /** @var non-empty-string $userId a UUID, never empty */
        $userId = $user->id()->value;

        $token = $this->jwt->builder()
            ->issuedBy(self::ISSUER)
            ->relatedTo($userId)
            ->issuedAt(new DateTimeImmutable('@' . $issuedAt))
            ->expiresAt(new DateTimeImmutable('@' . ($issuedAt + $this->ttlSeconds)))
            ->withClaim('role', $user->role()->value)
            ->getToken($this->jwt->signer(), $this->jwt->signingKey());

        return new AccessToken($token->toString(), $this->ttlSeconds);
    }
}
