<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\User;

use Makamay\StockFlow\Application\User\PasswordHasherInterface;
use Makamay\StockFlow\Domain\User\Password;

/**
 * Simple fake hasher for unit tests. Real hashing is tested separately.
 */
final readonly class FakePasswordHasher implements PasswordHasherInterface
{
    public function hash(Password $password): string
    {
        return 'hashed:' . $password->value;
    }

    public function verify(string $password, string $hash): bool
    {
        return $hash === 'hashed:' . $password;
    }

    public function needsRehash(string $hash): bool
    {
        return false;
    }
}
