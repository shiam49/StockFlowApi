<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\User;

use Faker\Factory;
use Makamay\StockFlow\Application\User\EmailAlreadyRegisteredException;
use Makamay\StockFlow\Application\User\RegisterUser;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\User\Password;
use Makamay\StockFlow\Domain\User\Role;
use Makamay\StockFlow\Domain\User\User;
use Makamay\StockFlow\Domain\User\UserId;
use Makamay\StockFlow\Tests\Unit\Application\Customer\InMemoryCustomerRepository;
use Makamay\StockFlow\Tests\Unit\Application\InMemoryTransactionManager;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The use case with in-memory repositories and a fake hasher: no database needed.
 */
final class RegisterUserTest extends TestCase
{
    // Follows the password rules; the tests only need a valid one.
    private const string PASSWORD = 'Secret123';

    private InMemoryUserRepository $users;

    private InMemoryCustomerRepository $customers;

    protected function setUp(): void
    {
        $this->users = new InMemoryUserRepository();
        $this->customers = new InMemoryCustomerRepository();
    }

    #[Test]
    public function it_saves_a_customer_and_a_customer_user_with_the_hashed_password(): void
    {
        $name = Factory::create()->name();
        $email = self::randomEmail();

        $user = $this->useCase()->handle($name, $email, Password::fromString(self::PASSWORD));

        self::assertSame([$user], $this->users->saved);
        self::assertSame(Role::Customer, $user->role());
        self::assertSame($email->value, $user->email()->value);
        self::assertSame('hashed:' . self::PASSWORD, $user->passwordHash());

        $customer = $user->customer();
        self::assertNotNull($customer);
        self::assertSame([$customer], $this->customers->saved);
        self::assertSame($name, $customer->name());
        self::assertSame($email->value, $customer->email()->value);
    }

    #[Test]
    public function it_refuses_an_email_that_already_has_a_user_and_saves_nothing(): void
    {
        $email = self::randomEmail();
        $this->register($email);

        // Same address in capitals.
        $this->assertEmailIsRefused($email, strtoupper($email->value));
        self::assertCount(1, $this->users->saved);
        self::assertCount(1, $this->customers->saved);
    }

    #[Test]
    public function it_refuses_the_email_of_a_customer_without_a_user_and_saves_nothing(): void
    {
        // E.g. created by staff through POST /v1/customers.
        $email = self::randomEmail();
        $this->customers->save(self::customer($email));

        $this->assertEmailIsRefused($email, $email->value);
        self::assertSame([], $this->users->saved);
        self::assertCount(1, $this->customers->saved);
    }

    #[Test]
    public function it_refuses_the_email_of_a_user_without_a_customer(): void
    {
        // Only the users repository knows the address (as it will for admins).
        $email = self::randomEmail();
        $this->users->save(User::forCustomer(UserId::generate(), self::customer($email), 'hashed:' . self::PASSWORD));

        $this->assertEmailIsRefused($email, $email->value);
        self::assertSame([], $this->customers->saved);
    }

    /**
     * Tries to register with $sentAs and checks it is refused with a
     * message that names the address already registered.
     */
    private function assertEmailIsRefused(Email $registered, string $sentAs): void
    {
        try {
            $this->register(Email::fromString($sentAs));
            self::fail('Expected an EmailAlreadyRegisteredException.');
        } catch (EmailAlreadyRegisteredException $exception) {
            self::assertSame(sprintf('The email "%s" is already registered.', $registered->value), $exception->getMessage());
        }
    }

    private function register(Email $email): User
    {
        return $this->useCase()->handle(Factory::create()->name(), $email, Password::fromString(self::PASSWORD));
    }

    private static function randomEmail(): Email
    {
        return Email::fromString(Factory::create()->safeEmail());
    }

    private static function customer(Email $email): Customer
    {
        return new Customer(CustomerId::generate(), Factory::create()->name(), $email);
    }

    private function useCase(): RegisterUser
    {
        return new RegisterUser($this->users, $this->customers, new FakePasswordHasher(), new InMemoryTransactionManager());
    }
}
