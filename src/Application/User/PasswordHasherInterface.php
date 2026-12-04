<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

use Makamay\StockFlow\Domain\User\Password;
use SensitiveParameter;

/**
 * Hashes passwords and verifies them.
 */
interface PasswordHasherInterface
{
    /**
     * A new hash with a random salt, so the same password gives a different hash each time.
     */
    public function hash(Password $password): string;

    /**
     * Whether the password matches the hash.
     */
    public function verify(#[SensitiveParameter] string $password, string $hash): bool;

    /**
     * Whether the hash was made with older settings and should be replaced
     * by a new hash the next time the user logs in.
     */
    public function needsRehash(string $hash): bool;
}
