<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Security;

use DateTimeImmutable;
use InvalidArgumentException;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Exception as JwtException;
use Lcobucci\JWT\UnencryptedToken;
use Lcobucci\JWT\Validation\Constraint\IssuedBy;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Makamay\StockFlow\Application\User\AccessTokenVerifierInterface;
use Makamay\StockFlow\Application\User\AuthenticatedUser;
use Makamay\StockFlow\Application\User\InvalidAccessTokenException;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\User\Role;
use Makamay\StockFlow\Domain\User\UserId;

/**
 * Validates JWT access tokens signed with the expected HS256 key.
 * Checks the issuer, expiration, user ID, and role.
 * Rejects tokens using unsigned or unexpected algorithms.
 */
final readonly class JwtAccessTokenVerifier implements AccessTokenVerifierInterface
{
    public function __construct(
        private Configuration $jwt,
    ) {}

    public function verify(string $accessToken): AuthenticatedUser
    {
        if ($accessToken === '') {
            throw InvalidAccessTokenException::create();
        }

        try {
            $token = $this->jwt->parser()->parse($accessToken);
        } catch (JwtException) {
            throw InvalidAccessTokenException::create();
        }

        $isValid = $token instanceof UnencryptedToken
            && $this->jwt->validator()->validate(
                $token,
                new SignedWith($this->jwt->signer(), $this->jwt->verificationKey()),
                new IssuedBy(JwtAccessTokenIssuer::ISSUER),
            )
            // isExpired() is false for a token without "exp", so "exp" is required too.
            && $token->claims()->has('exp')
            && !$token->isExpired(new DateTimeImmutable());

        if (!$isValid) {
            throw InvalidAccessTokenException::create();
        }

        $userId = $token->claims()->get('sub');
        $role = $token->claims()->get('role');
        $customerId = $token->claims()->get(JwtAccessTokenIssuer::CUSTOMER_ID_CLAIM);

        if (!is_string($userId) || !is_string($role)) {
            throw InvalidAccessTokenException::create();
        }

        try {
            return match (Role::tryFrom($role)) {
                Role::Admin => AuthenticatedUser::admin(UserId::fromString($userId)),
                // A customer token without a customer ID is invalid too.
                Role::Customer => AuthenticatedUser::customer(
                    UserId::fromString($userId),
                    CustomerId::fromString(is_string($customerId) ? $customerId : ''),
                ),
                null => throw InvalidAccessTokenException::create(),
            };
        } catch (InvalidArgumentException) {
            throw InvalidAccessTokenException::create();
        }
    }
}
