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
    public function hash(#[SensitiveParameter] string $password): string;

    /**
     * Whether the password matches the hash.
     */
    public function verify(#[SensitiveParameter] string $password, string $hash): bool;

    /**
     * Whether the password hash needs updating after the next login.
     */
    public function needsRehash(string $hash): bool;

    /**
    * A fake hash, used when someone logs in with an email that has no account.
    *
    * Checking a password is slow on purpose. If an unknown email skipped
    * that check, its answer would come back much faster, and an attacker
    * could measure the time to find out which emails have an account.
    * Checking against this hash makes both cases take the same time.
    */
    public function dummyHash(): string;
}
