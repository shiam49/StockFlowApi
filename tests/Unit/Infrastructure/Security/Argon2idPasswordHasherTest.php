<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Infrastructure\Security;

use Makamay\StockFlow\Infrastructure\Security\Argon2idPasswordHasher;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class Argon2idPasswordHasherTest extends TestCase
{
    #[Test]
    public function it_makes_an_argon2id_hash_that_verifies_only_the_same_password(): void
    {
        $hasher = new Argon2idPasswordHasher();

        $hash = $hasher->hash('Secret123');

        self::assertStringStartsWith('$argon2id$', $hash);
        self::assertStringNotContainsString('Secret123', $hash);
        self::assertTrue($hasher->verify('Secret123', $hash));
        self::assertFalse($hasher->verify('secret123', $hash));
        self::assertFalse($hasher->needsRehash($hash));
    }

    #[Test]
    public function the_same_password_gets_a_different_hash_each_time(): void
    {
        $hasher = new Argon2idPasswordHasher();

        self::assertNotSame($hasher->hash('Secret123'), $hasher->hash('Secret123'));
    }

    #[Test]
    public function a_hash_made_with_another_algorithm_needs_a_rehash(): void
    {
        $hasher = new Argon2idPasswordHasher();
        $bcryptHash = password_hash('Secret123', PASSWORD_BCRYPT);

        // Old hashes still work; they get replaced on the next login.
        self::assertTrue($hasher->verify('Secret123', $bcryptHash));
        self::assertTrue($hasher->needsRehash($bcryptHash));
    }

    #[Test]
    public function the_dummy_hash_uses_the_current_settings_and_matches_no_usual_password(): void
    {
        $hasher = new Argon2idPasswordHasher();

        // Same settings as real hashes, so checking it takes as long.
        self::assertFalse($hasher->needsRehash($hasher->dummyHash()));
        self::assertFalse($hasher->verify('', $hasher->dummyHash()));
        self::assertFalse($hasher->verify('Secret123', $hasher->dummyHash()));
    }
}
