<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\User;

use Makamay\StockFlow\Application\User\RefreshTokenRepositoryInterface;
use Makamay\StockFlow\Domain\User\RefreshToken;
use Makamay\StockFlow\Domain\User\RefreshTokenId;

/**
 * Keeps refresh tokens in an array, for unit tests of use cases.
 * Records which hashes were looked up with a lock.
 */
final class InMemoryRefreshTokenRepository implements RefreshTokenRepositoryInterface
{
    /** @var list<RefreshToken> */
    public array $saved = [];

    /** @var list<string> */
    public array $lockedHashes = [];

    public function save(RefreshToken $refreshToken): void
    {
        $this->saved[] = $refreshToken;
    }

    public function findByHash(string $tokenHash): ?RefreshToken
    {
        foreach ($this->saved as $refreshToken) {
            if ($refreshToken->tokenHash() === $tokenHash) {
                return $refreshToken;
            }
        }

        return null;
    }

    public function findByHashForUpdate(string $tokenHash): ?RefreshToken
    {
        $this->lockedHashes[] = $tokenHash;

        return $this->findByHash($tokenHash);
    }

    public function findUnrevokedInFamily(RefreshTokenId $familyId): array
    {
        return array_values(array_filter(
            $this->saved,
            static fn(RefreshToken $token): bool => $token->familyId()->value === $familyId->value && !$token->isRevoked(),
        ));
    }
}
