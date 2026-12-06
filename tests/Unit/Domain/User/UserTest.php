<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Domain\User;

use DateTimeImmutable;
use Faker\Factory;
use InvalidArgumentException;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\User\Role;
use Makamay\StockFlow\Domain\User\User;
use Makamay\StockFlow\Domain\User\UserId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    #[Test]
    public function a_customer_user_has_the_customer_role_and_the_customers_email(): void
    {
        $faker = Factory::create();
        $customer = new Customer(CustomerId::generate(), $faker->name(), Email::fromString($faker->safeEmail()));
        $id = UserId::generate();

        $before = new DateTimeImmutable('now');
        $user = User::forCustomer($id, $customer, '$argon2id$some-hash');

        self::assertSame($id->value, $user->id()->value);
        self::assertSame($customer, $user->customer());
        self::assertSame($customer->email()->value, $user->email()->value);
        self::assertSame('$argon2id$some-hash', $user->passwordHash());
        self::assertSame(Role::Customer, $user->role());
        self::assertSame('UTC', $user->createdAt()->getTimezone()->getName());
        self::assertGreaterThanOrEqual($before->getTimestamp(), $user->createdAt()->getTimestamp());
    }

    #[Test]
    public function it_rejects_an_empty_password_hash(): void
    {
        $customer = new Customer(CustomerId::generate(), 'Ada Lovelace', Email::fromString('ada@example.com'));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The password hash must not be empty.');

        User::forCustomer(UserId::generate(), $customer, '');
    }

    #[Test]
    public function the_password_hash_can_be_replaced_but_not_by_an_empty_one(): void
    {
        $customer = new Customer(CustomerId::generate(), 'Max Mustermann', Email::fromString('max@example.com'));
        $user = User::forCustomer(UserId::generate(), $customer, 'old-hash');

        $user->changePasswordHash('new-hash');
        self::assertSame('new-hash', $user->passwordHash());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The password hash must not be empty.');

        $user->changePasswordHash('');
    }

    #[Test]
    public function an_admin_has_the_admin_role_and_no_customer(): void
    {
        $id = UserId::generate();

        $admin = User::admin($id, Email::fromString('admin@example.com'), 'hash');

        self::assertSame($id->value, $admin->id()->value);
        self::assertSame('admin@example.com', $admin->email()->value);
        self::assertSame(Role::Admin, $admin->role());
        self::assertNull($admin->customer());
    }
}
