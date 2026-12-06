<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\User;

use Faker\Factory;
use Makamay\StockFlow\Application\User\CreateAdmin;
use Makamay\StockFlow\Application\User\EmailAlreadyRegisteredException;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\User\Password;
use Makamay\StockFlow\Domain\User\Role;
use Makamay\StockFlow\Tests\Unit\Application\InMemoryTransactionManager;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CreateAdminTest extends TestCase
{
    private const string PASSWORD = 'Secret123';

    #[Test]
    public function it_saves_an_admin_with_the_hashed_password(): void
    {
        $users = new InMemoryUserRepository();
        $email = Email::fromString(Factory::create()->safeEmail());

        $admin = self::useCase($users)->handle($email, Password::fromString(self::PASSWORD));

        self::assertSame([$admin], $users->saved);
        self::assertSame(Role::Admin, $admin->role());
        self::assertSame($email->value, $admin->email()->value);
        self::assertSame('hashed:' . self::PASSWORD, $admin->passwordHash());
        self::assertNull($admin->customer());
    }

    #[Test]
    public function it_refuses_an_email_that_already_has_a_user(): void
    {
        $users = new InMemoryUserRepository();
        $email = Email::fromString(Factory::create()->safeEmail());
        self::useCase($users)->handle($email, Password::fromString(self::PASSWORD));

        try {
            self::useCase($users)->handle($email, Password::fromString('Other1234'));
            self::fail('Expected an EmailAlreadyRegisteredException.');
        } catch (EmailAlreadyRegisteredException $exception) {
            self::assertSame(sprintf('The email "%s" is already registered.', $email->value), $exception->getMessage());
        }

        self::assertCount(1, $users->saved);
    }

    private static function useCase(InMemoryUserRepository $users): CreateAdmin
    {
        return new CreateAdmin($users, new FakePasswordHasher(), new InMemoryTransactionManager());
    }
}
