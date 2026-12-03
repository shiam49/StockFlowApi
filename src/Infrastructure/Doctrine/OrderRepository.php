<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Doctrine;

use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Makamay\StockFlow\Application\Order\OrderFilter;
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

    public function search(OrderFilter $filter, int $limit, ?OrderId $before = null): array
    {
        $query = $this->entityManager->createQueryBuilder()
            ->select('o')
            ->from(Order::class, 'o')
            ->orderBy('o.id', 'DESC')
            ->setMaxResults($limit);

        if ($filter->customerId !== null) {
            $query->andWhere('IDENTITY(o.customer) = :customerId')
                ->setParameter('customerId', $filter->customerId->value);
        }

        if ($filter->status !== null) {
            $query->andWhere('o.status = :status')
                ->setParameter('status', $filter->status->value);
        }

        // Keyset pagination, newest first: UUID v7 IDs grow over time, so
        // "older than the last order of the previous page" is id < before.
        if ($before !== null) {
            $query->andWhere('o.id < :before')
                ->setParameter('before', $before->value);
        }

        /** @var list<Order> $orders */
        $orders = $query->getQuery()->getResult();

        $this->loadLines($orders);

        return $orders;
    }

    /**
     * Loads all order lines in one query to avoid the N+1 problem.
     *
     * @param list<Order> $orders
     */
    private function loadLines(array $orders): void
    {
        if ($orders === []) {
            return;
        }

        // Loads the lines into the existing orders.
        $this->entityManager->createQueryBuilder()
            ->select('o', 'line')
            ->from(Order::class, 'o')
            ->leftJoin('o.lines', 'line')
            ->where('o.id IN (:ids)')
            ->setParameter('ids', array_map(static fn(Order $order): string => $order->id()->value, $orders))
            ->orderBy('line.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
