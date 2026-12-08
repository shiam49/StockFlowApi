<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Security;

use DateTimeImmutable;
use Lcobucci\JWT\Configuration;
use Makamay\StockFlow\Application\User\AccessTokenDto;
use Makamay\StockFlow\Application\User\AccessTokenIssuerInterface;
use Makamay\StockFlow\Domain\User\User;

/**
 * Issues access tokens as JWTs (lcobucci/jwt), signed with HS256 and the
 * JWT_SECRET (see the Configuration entry in config/definitions.php).
 *
 * Claims: iss "stockflow", sub = user ID, iat, exp, role, and for customers
 * cid = customer ID. A JWT can't be revoked before it expires, so it is
 * short-lived (JWT_TTL_SECONDS).
 */
final readonly class JwtAccessTokenIssuer implements AccessTokenIssuerInterface
{
    public const string ISSUER = 'stockflow';

    // The customer ID of a customer user (admins have none).
    public const string CUSTOMER_ID_CLAIM = 'cid';

    /**
     * @param positive-int $ttlSeconds
     */
    public function __construct(
        private Configuration $jwt,
        private int $ttlSeconds,
    ) {}

    public function issue(User $user): AccessTokenDto
    {
        // Whole seconds: with microseconds the library writes iat and exp as decimals.
        $issuedAt = time();

        /** @var non-empty-string $userId a UUID, never empty */
        $userId = $user->id()->value;

        $builder = $this->jwt->builder()
            ->issuedBy(self::ISSUER)
            ->relatedTo($userId)
            ->issuedAt(new DateTimeImmutable('@' . $issuedAt))
            ->expiresAt(new DateTimeImmutable('@' . ($issuedAt + $this->ttlSeconds)))
            ->withClaim('role', $user->role()->value);

        $customer = $user->customer();
        if ($customer !== null) {
            $builder = $builder->withClaim(self::CUSTOMER_ID_CLAIM, $customer->id()->value);
        }

        $token = $builder->getToken($this->jwt->signer(), $this->jwt->signingKey());

        return new AccessTokenDto($token->toString(), $this->ttlSeconds);
    }
}
