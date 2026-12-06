<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

use DateTimeImmutable;
use DateTimeZone;
use Makamay\StockFlow\Application\Transaction\TransactionManager;
use SensitiveParameter;

/**
 * Revokes all refresh tokens for the given login.
 */
final readonly class LogOutUser
{
    public function __construct(
        private RefreshTokenRepositoryInterface $refreshTokens,
        private TransactionManager $transactions,
    ) {}

    public function handle(#[SensitiveParameter] string $refreshToken): void
    {
        $hash = RefreshTokenIssuer::hashOf($refreshToken);

        $this->transactions->transactional(function () use ($hash): void {
            $token = $this->refreshTokens->findByHash($hash);

            if ($token === null) {
                return;
            }

            $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));

            foreach ($this->refreshTokens->findUnrevokedInFamily($token->familyId()) as $familyToken) {
                $familyToken->revoke($now);
            }
        });
    }
}
