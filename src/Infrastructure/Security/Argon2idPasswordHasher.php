<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Security;

use Makamay\StockFlow\Application\User\PasswordHasherInterface;
use SensitiveParameter;

/**
 * Hashes passwords using Argon2id with PHP's default settings.
 * The hash stores the algorithm, settings, and salt, so password_verify()
 * can verify passwords without extra information.
 */
final readonly class Argon2idPasswordHasher implements PasswordHasherInterface
{
    private const string DUMMY_HASH = '$argon2id$v=19$m=65536,t=4,p=1$RTc1OFMuSFlkbjRQeWVhSA$gHY8QzF1E/2ttumqe1IBqm7J4DG7r3eqSut1QPFZkQM';

    public function hash(#[SensitiveParameter] string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID);
    }

    public function verify(#[SensitiveParameter] string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_ARGON2ID);
    }

    public function dummyHash(): string
    {
        return self::DUMMY_HASH;
    }
}
