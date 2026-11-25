<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Database;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Faker\Factory;
use Makamay\StockFlow\Application\Customer\CustomerNotFoundException;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Infrastructure\Doctrine\CustomerRepository;
use PHPUnit\Framework\Attributes\Test;

final class CustomerRepositoryTest extends DatabaseTestCase
{
    private CustomerRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new CustomerRepository($this->entityManager);
    }

    #[Test]
    public function a_saved_customer_can_be_loaded_by_its_id(): void
    {
        $faker = Factory::create();
        $customer = new Customer(CustomerId::generate(), $faker->name(), Email::fromString($faker->safeEmail()));

        $this->repository->save($customer);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $loaded = $this->repository->get($customer->id());

        self::assertNotSame($customer, $loaded);
        self::assertSame($customer->id()->value, $loaded->id()->value);
        self::assertSame($customer->name(), $loaded->name());
        self::assertSame($customer->email()->value, $loaded->email()->value);
    }

    #[Test]
    public function get_throws_when_the_customer_does_not_exist(): void
    {
        $this->expectException(CustomerNotFoundException::class);

        $this->repository->get(CustomerId::generate());
    }

    #[Test]
    public function exists_with_email_finds_only_saved_addresses(): void
    {
        $this->repository->save(new Customer(CustomerId::generate(), 'Makamay Mahmud', Email::fromString('makamay@example.com')));
        $this->entityManager->flush();

        self::assertTrue($this->repository->existsWithEmail(Email::fromString('Makamay@example.com')));
        self::assertFalse($this->repository->existsWithEmail(Email::fromString('grace@example.com')));
    }

    #[Test]
    public function the_database_rejects_a_second_customer_with_the_same_email(): void
    {
        $this->repository->save(new Customer(CustomerId::generate(), 'Makamay Mahmud', Email::fromString('makamay@example.com')));
        $this->repository->save(new Customer(CustomerId::generate(), 'Mahmud Makamay', Email::fromString('makamay@example.com')));

        $this->expectException(UniqueConstraintViolationException::class);

        $this->entityManager->flush();
    }
}
