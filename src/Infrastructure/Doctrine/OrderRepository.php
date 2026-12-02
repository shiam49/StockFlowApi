<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Doctrine;

use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Makamay\StockFlow\Application\Order\OrderNotFoundException;
use Makamay\StockFlow\Application\Order\OrderRepositoryInterface;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;

/**
 * save() persists the order and its lines through cascade-persist.
 * TransactionManager handles the flush and commit in one transaction.
 */
final readonly class OrderRepository implements OrderRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function save(Order $order): void
    {
        $this->entityManager->persist($order);
    }

    public function get(OrderId $id): Order
    {
        return $this->entityManager->find(Order::class, $id->value)
            ?? throw OrderNotFoundException::withId($id);
    }

    public function getForUpdate(OrderId $id): Order
    {
        // The query locks the database row and returns the already-loaded order
        // without refreshing it.
        $order = $this->entityManager->createQueryBuilder()
            ->select('o')
            ->from(Order::class, 'o')
            ->where('o.id = :id')
            ->setParameter('id', $id->value)
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getOneOrNullResult();

        return $order instanceof Order ? $order : throw OrderNotFoundException::withId($id);
    }
}
