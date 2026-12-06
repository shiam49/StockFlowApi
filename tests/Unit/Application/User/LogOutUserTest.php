<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\User;

use Makamay\StockFlow\Application\User\LogOutUser;
use Makamay\StockFlow\Application\User\RefreshTokenIssuer;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\User\User;
use Makamay\StockFlow\Domain\User\UserId;
use Makamay\StockFlow\Tests\Unit\Application\InMemoryTransactionManager;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class LogOutUserTest extends TestCase
{
    #[Test]
    public function it_revokes_every_token_of_that_login_only(): void
    {
        $refreshTokens = new InMemoryRefreshTokenRepository();
        $issuer = new RefreshTokenIssuer($refreshTokens, 3600);
        $user = self::user();

        $token = $issuer->issue($user);
        $issuer->issue($user, $refreshTokens->saved[0]->familyId());
        $otherLogin = $issuer->issue($user);

        (new LogOutUser($refreshTokens, new InMemoryTransactionManager()))->handle($token);

        [$first, $second, $other] = $refreshTokens->saved;
        self::assertTrue($first->isRevoked());
        self::assertTrue($second->isRevoked());
        self::assertFalse($other->isRevoked());
        self::assertSame(RefreshTokenIssuer::hashOf($otherLogin), $other->tokenHash());
    }

    #[Test]
    public function an_unknown_token_changes_nothing(): void
    {
        $refreshTokens = new InMemoryRefreshTokenRepository();
        (new RefreshTokenIssuer($refreshTokens, 3600))->issue(self::user());

        (new LogOutUser($refreshTokens, new InMemoryTransactionManager()))->handle(bin2hex(random_bytes(32)));

        self::assertFalse($refreshTokens->saved[0]->isRevoked());
    }

    private static function user(): User
    {
        $customer = new Customer(CustomerId::generate(), 'Ada Lovelace', Email::fromString('ada@example.com'));

        return User::forCustomer(UserId::generate(), $customer, 'hash');
    }
}
