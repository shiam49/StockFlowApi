<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Makamay\StockFlow\Domain\User\RefreshToken;
use Makamay\StockFlow\Domain\User\RefreshTokenId;
use Makamay\StockFlow\Domain\User\User;
use SensitiveParameter;

/**
 * Generates a secure random refresh token and sends it to the client.
 * Only its SHA-256 hash is stored in the database, never the original token.
 *
 * SHA-256 is fast and secure enough because refresh tokens are randomly
 * generated and hard to guess.
 */
final readonly class RefreshTokenIssuer
{
    /**
     * @param positive-int $ttlSeconds how long a new token is valid
     */
    public function __construct(
        private RefreshTokenRepositoryInterface $refreshTokens,
        private int $ttlSeconds,
    ) {}

    /**
     * Creates and stores a new refresh token, returning the original token
     * to the client. If no family is provided, starts a new token family.
     * Must be called inside a transaction.
     *
     * @return non-empty-string
     */
    public function issue(User $user, ?RefreshTokenId $familyId = null): string
    {
        $token = bin2hex(random_bytes(32));
        $id = RefreshTokenId::generate();
        $expiresAt = (new DateTimeImmutable('now', new DateTimeZone('UTC')))
            ->add(new DateInterval(sprintf('PT%dS', $this->ttlSeconds)));

        $this->refreshTokens->save(new RefreshToken($id, $user, $familyId ?? $id, self::hashOf($token), $expiresAt));

        return $token;
    }

    /**
     * The hash that is stored for a token, also used to look it up.
     */
    public static function hashOf(#[SensitiveParameter] string $token): string
    {
        return hash('sha256', $token);
    }
}
