<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\User;

use Makamay\StockFlow\Application\User\AuthenticatedUser;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\User\Role;
use Makamay\StockFlow\Domain\User\UserId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AuthenticatedUserTest extends TestCase
{
    #[Test]
    public function a_customer_may_act_only_for_their_own_customer(): void
    {
        $customerId = CustomerId::generate();
        $customer = AuthenticatedUser::customer(UserId::generate(), $customerId);

        self::assertTrue($customer->hasRole(Role::Customer));
        self::assertSame($customerId, $customer->customerId);
        self::assertTrue($customer->mayActFor(CustomerId::fromString($customerId->value)));
        self::assertFalse($customer->mayActFor(CustomerId::generate()));
    }

    #[Test]
    public function an_admin_may_act_for_every_customer(): void
    {
        $admin = AuthenticatedUser::admin(UserId::generate());

        self::assertTrue($admin->hasRole(Role::Admin));
        self::assertNull($admin->customerId);
        self::assertTrue($admin->mayActFor(CustomerId::generate()));
    }
}
