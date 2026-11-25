<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Customer;

use Faker\Factory;
use Makamay\StockFlow\Application\Customer\CreateCustomer;
use Makamay\StockFlow\Application\Customer\CustomerEmailAlreadyExistsException;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Tests\Unit\Application\InMemoryTransactionManager;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The use case with an in-memory repository: no database needed.
 */
final class CreateCustomerTest extends TestCase
{
    private InMemoryCustomerRepository $customers;

    protected function setUp(): void
    {
        $this->customers = new InMemoryCustomerRepository();
    }

    #[Test]
    public function it_creates_and_saves_a_customer(): void
    {
        $faker = Factory::create();
        $name = $faker->name();
        $email = Email::fromString($faker->safeEmail());

        $customer = $this->useCase()->handle($name, $email);

        self::assertSame($name, $customer->name());
        self::assertSame($email->value, $customer->email()->value);
        self::assertSame([$customer], $this->customers->saved);
    }

    #[Test]
    public function it_refuses_an_email_that_is_already_used_and_saves_nothing(): void
    {
        $this->customers->save(new Customer(CustomerId::generate(), 'Ada Lovelace', Email::fromString('ada@example.com')));

        try {
            $this->useCase()->handle('Another Ada', Email::fromString('ADA@example.com'));
            self::fail('Expected a CustomerEmailAlreadyExistsException.');
        } catch (CustomerEmailAlreadyExistsException $exception) {
            self::assertSame('A customer with email "ada@example.com" already exists.', $exception->getMessage());
            self::assertCount(1, $this->customers->saved);
        }
    }

    private function useCase(): CreateCustomer
    {
        return new CreateCustomer($this->customers, new InMemoryTransactionManager());
    }
}
