<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\User;

use Makamay\StockFlow\Application\User\PasswordHasherInterface;

/**
 * Simple fake hasher for unit tests. Real hashing is tested separately.
 * Supports old hashes to test password rehashing.
 * Records all checked hashes in $verifiedHashes.
 */
final class FakePasswordHasher implements PasswordHasherInterface
{
    public const string DUMMY_HASH = 'dummy-hash';

    /** @var list<string> */
    public array $verifiedHashes = [];

    public function hash(string $password): string
    {
        return 'hashed:' . $password;
    }

    public function verify(string $password, string $hash): bool
    {
        $this->verifiedHashes[] = $hash;

        return $hash === 'hashed:' . $password || $hash === 'old:' . $password;
    }

    public function needsRehash(string $hash): bool
    {
        return !str_starts_with($hash, 'hashed:');
    }

    public function dummyHash(): string
    {
        return self::DUMMY_HASH;
    }
}
