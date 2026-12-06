<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\User;

use DateTimeImmutable;
use Makamay\StockFlow\Application\User\RefreshTokenIssuer;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\User\RefreshTokenId;
use Makamay\StockFlow\Domain\User\User;
use Makamay\StockFlow\Domain\User\UserId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class RefreshTokenIssuerTest extends TestCase
{
    #[Test]
    public function it_returns_a_random_token_and_saves_only_its_hash(): void
    {
        $refreshTokens = new InMemoryRefreshTokenRepository();
        $issuer = new RefreshTokenIssuer($refreshTokens, 3600);
        $user = self::user();

        $before = new DateTimeImmutable();
        $token = $issuer->issue($user);
        $after = new DateTimeImmutable();

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
        self::assertNotSame($token, $issuer->issue($user));

        $saved = $refreshTokens->saved[0];
        self::assertSame(hash('sha256', $token), $saved->tokenHash());
        self::assertSame(RefreshTokenIssuer::hashOf($token), $saved->tokenHash());
        self::assertSame($user, $saved->user());
        self::assertGreaterThanOrEqual($before->getTimestamp() + 3600, $saved->expiresAt()->getTimestamp());
        self::assertLessThanOrEqual($after->getTimestamp() + 3600, $saved->expiresAt()->getTimestamp());
    }

    #[Test]
    public function without_a_family_the_token_starts_its_own(): void
    {
        $refreshTokens = new InMemoryRefreshTokenRepository();

        (new RefreshTokenIssuer($refreshTokens, 3600))->issue(self::user());

        self::assertSame($refreshTokens->saved[0]->id()->value, $refreshTokens->saved[0]->familyId()->value);
    }

    #[Test]
    public function a_given_family_is_kept(): void
    {
        $refreshTokens = new InMemoryRefreshTokenRepository();
        $familyId = RefreshTokenId::generate();

        (new RefreshTokenIssuer($refreshTokens, 3600))->issue(self::user(), $familyId);

        self::assertSame($familyId->value, $refreshTokens->saved[0]->familyId()->value);
        self::assertNotSame($familyId->value, $refreshTokens->saved[0]->id()->value);
    }

    private static function user(): User
    {
        $customer = new Customer(CustomerId::generate(), 'Ada Lovelace', Email::fromString('ada@example.com'));

        return User::forCustomer(UserId::generate(), $customer, 'hash');
    }
}
