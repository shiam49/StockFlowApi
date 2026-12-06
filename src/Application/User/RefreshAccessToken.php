<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

use DateTimeImmutable;
use DateTimeZone;
use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Psr\Log\LoggerInterface;
use SensitiveParameter;

/**
 * Exchanges a refresh token for new access and a new refresh.
 * The old refresh token is revoked.
 */
final readonly class RefreshAccessToken
{
    public function __construct(
        private RefreshTokenRepositoryInterface $refreshTokens,
        private RefreshTokenIssuer $refreshTokenIssuer,
        private AccessTokenIssuerInterface $accessTokens,
        private TransactionManager $transactions,
        private LoggerInterface $logger,
    ) {}

    /**
     * @throws InvalidRefreshTokenException for an unknown, expired, used or revoked token
     */
    public function handle(#[SensitiveParameter] string $refreshToken): AuthTokensDto
    {
        $hash = RefreshTokenIssuer::hashOf($refreshToken);

        // Returns null instead of throwing, so that revoking a family below
        // is committed (an exception would roll it back).
        $tokens = $this->transactions->transactional(function () use ($hash): ?AuthTokensDto {
            // Locked: two requests with the same token can't both use it.
            $token = $this->refreshTokens->findByHashForUpdate($hash);
            $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));

            if ($token === null || $token->isExpiredAt($now)) {
                return null;
            }

            if ($token->isRevoked()) {
                // A used token came back: it was probably copied. Revoke
                // the whole login, for the thief and the real user alike.
                foreach ($this->refreshTokens->findUnrevokedInFamily($token->familyId()) as $familyToken) {
                    $familyToken->revoke($now);
                }

                $this->logger->warning('A used refresh token was sent again; all tokens of that login were revoked.', [
                    'userId' => $token->user()->id()->value,
                    'familyId' => $token->familyId()->value,
                ]);

                return null;
            }

            $token->revoke($now);

            return new AuthTokensDto(
                $this->accessTokens->issue($token->user()),
                $this->refreshTokenIssuer->issue($token->user(), $token->familyId()),
            );
        });

        return $tokens ?? throw InvalidRefreshTokenException::create();
    }
}
