<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

use Makamay\StockFlow\Domain\User\RefreshToken;
use Makamay\StockFlow\Domain\User\RefreshTokenId;

/**
 * Stores and loads refresh tokens. Use cases depend on this interface;
 * Infrastructure provides the implementation.
 */
interface RefreshTokenRepositoryInterface
{
    /**
     * Adds the token. It is written to the database when the
     * surrounding TransactionManager::transactional() call commits.
     */
    public function save(RefreshToken $refreshToken): void;

    /**
     * The token with this hash, or null when there is none.
     */
    public function findByHash(string $tokenHash): ?RefreshToken;

    /**
     * Finds a refresh token and locks its database row to prevent
     * another request from using it at the same time.
     * Must be called inside a transaction.
     */
    public function findByHashForUpdate(string $tokenHash): ?RefreshToken;
    /**
     * Finds all active tokens in a family (usually only the newest one).
     *
     * @return list<RefreshToken>
     */
    public function findUnrevokedInFamily(RefreshTokenId $familyId): array;
}
