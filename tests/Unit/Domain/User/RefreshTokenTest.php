<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Domain\User;

use DateTimeImmutable;
use InvalidArgumentException;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\User\RefreshToken;
use Makamay\StockFlow\Domain\User\RefreshTokenId;
use Makamay\StockFlow\Domain\User\User;
use Makamay\StockFlow\Domain\User\UserId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class RefreshTokenTest extends TestCase
{
    #[Test]
    public function a_new_token_keeps_its_data_and_is_usable(): void
    {
        $user = self::user();
        $id = RefreshTokenId::generate();
        $familyId = RefreshTokenId::generate();
        $hash = hash('sha256', 'token');
        $expiresAt = new DateTimeImmutable('+1 day');

        $token = new RefreshToken($id, $user, $familyId, $hash, $expiresAt);

        self::assertSame($id->value, $token->id()->value);
        self::assertSame($user, $token->user());
        self::assertSame($familyId->value, $token->familyId()->value);
        self::assertSame($hash, $token->tokenHash());
        self::assertSame($expiresAt, $token->expiresAt());
        self::assertSame('UTC', $token->createdAt()->getTimezone()->getName());
        self::assertNull($token->revokedAt());
        self::assertFalse($token->isRevoked());
    }

    #[Test]
    public function it_is_expired_from_its_expiry_time_on(): void
    {
        $expiresAt = new DateTimeImmutable('2026-12-05 12:00:00');
        $token = self::token($expiresAt);

        self::assertFalse($token->isExpiredAt($expiresAt->modify('-1 second')));
        self::assertTrue($token->isExpiredAt($expiresAt));
        self::assertTrue($token->isExpiredAt($expiresAt->modify('+1 second')));
    }

    #[Test]
    public function revoking_twice_keeps_the_first_time(): void
    {
        $token = self::token(new DateTimeImmutable('+1 day'));
        $first = new DateTimeImmutable('2026-12-05 10:00:00');

        $token->revoke($first);
        $token->revoke(new DateTimeImmutable('2026-12-05 11:00:00'));

        self::assertTrue($token->isRevoked());
        self::assertSame($first, $token->revokedAt());
    }

    #[Test]
    #[DataProvider('invalidHashes')]
    public function it_rejects_a_malformed_hash(string $hash): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The token hash must be 64 lowercase hex characters.');

        new RefreshToken(RefreshTokenId::generate(), self::user(), RefreshTokenId::generate(), $hash, new DateTimeImmutable('+1 day'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidHashes(): iterable
    {
        yield 'empty' => [''];
        yield 'plain token instead of a hash' => ['my-refresh-token'];
        yield 'uppercase' => [strtoupper(hash('sha256', 'token'))];
        yield 'too short' => [substr(hash('sha256', 'token'), 1)];
    }

    private static function token(DateTimeImmutable $expiresAt): RefreshToken
    {
        $id = RefreshTokenId::generate();

        return new RefreshToken($id, self::user(), $id, hash('sha256', 'token'), $expiresAt);
    }

    private static function user(): User
    {
        $customer = new Customer(CustomerId::generate(), 'Max Mustermann', Email::fromString('max@example.com'));

        return User::forCustomer(UserId::generate(), $customer, 'hash');
    }
}
