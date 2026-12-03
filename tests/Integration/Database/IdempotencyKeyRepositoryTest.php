<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Database;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Faker\Factory;
use Makamay\StockFlow\Application\Order\IdempotencyKey;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Infrastructure\Doctrine\IdempotencyKeyRepository;
use PHPUnit\Framework\Attributes\Test;

final class IdempotencyKeyRepositoryTest extends DatabaseTestCase
{
    private IdempotencyKeyRepository $repository;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new IdempotencyKeyRepository($this->entityManager);

        // A key needs a saved order (foreign key), an order a saved customer.
        $faker = Factory::create();
        $customer = new Customer(CustomerId::generate(), $faker->name(), Email::fromString($faker->safeEmail()));
        $this->order = new Order(OrderId::generate(), $customer, 'EUR');
        $this->entityManager->persist($customer);
        $this->entityManager->persist($this->order);
    }

    #[Test]
    public function a_saved_key_is_found_with_its_order(): void
    {
        $hash = hash('sha256', 'request');
        $this->repository->save(new IdempotencyKey('key-1', $hash, $this->order));
        $this->entityManager->flush();
        $this->entityManager->clear();

        $found = $this->repository->find('key-1');

        self::assertNotNull($found);
        self::assertSame('key-1', $found->key());
        self::assertSame($this->order->id()->value, $found->order()->id()->value);
        self::assertTrue($found->matches($hash));
        self::assertSame(
            ['request_hash' => $hash, 'order_id' => $this->order->id()->value],
            $this->entityManager->getConnection()->fetchAssociative(
                'SELECT request_hash, order_id FROM idempotency_keys WHERE idempotency_key = ?',
                ['key-1'],
            ),
        );
    }

    #[Test]
    public function an_unused_key_is_not_found(): void
    {
        self::assertNull($this->repository->find('never-used'));
    }

    #[Test]
    public function the_database_allows_each_key_only_once(): void
    {
        $this->repository->save(new IdempotencyKey('key-1', hash('sha256', 'request'), $this->order));
        $this->entityManager->flush();

        // Plain SQL, like a second request that didn't see the first key yet.
        $this->expectException(UniqueConstraintViolationException::class);

        $this->entityManager->getConnection()->executeStatement(
            'INSERT INTO idempotency_keys (idempotency_key, request_hash, order_id, created_at) VALUES (?, ?, ?, NOW())',
            ['key-1', hash('sha256', 'other'), $this->order->id()->value],
        );
    }
}
