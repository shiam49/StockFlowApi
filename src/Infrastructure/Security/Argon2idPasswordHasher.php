<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Security;

use Makamay\StockFlow\Application\User\PasswordHasherInterface;
use Makamay\StockFlow\Domain\User\Password;
use SensitiveParameter;

/**
 * Hashes passwords using Argon2id with PHP's default settings.
 * The hash stores the algorithm, settings, and salt, so password_verify()
 * can verify passwords without extra information.
 */
final readonly class Argon2idPasswordHasher implements PasswordHasherInterface
{
    public function hash(Password $password): string
    {
        return password_hash($password->value, PASSWORD_ARGON2ID);
    }

    public function verify(#[SensitiveParameter] string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_ARGON2ID);
    }
}
