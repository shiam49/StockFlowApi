<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Makamay\StockFlow\Application\Order\OrderNotFoundException;
use Makamay\StockFlow\Application\Order\OrderRepositoryInterface;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;

/**
 * save() only hands the order to Doctrine
 * the TransactionManager flushes and commits, so one use
 * case writes everything in one transaction.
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
}
