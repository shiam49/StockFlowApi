<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;

/**
 * Stores and loads orders together with their lines
 */
interface OrderRepositoryInterface
{
    public function save(Order $order): void;

    /**
     * @throws OrderNotFoundException
     */
    public function get(OrderId $id): Order;

    /**
     * Loads and locks the order until the transaction ends.
     * Other requests must wait before changing the same order.
     *
     * This method must be called inside TransactionManager::transactional().
     *
     * @throws OrderNotFoundException
     */
    public function getForUpdate(OrderId $id): Order;

    /**
     * One page of matching orders, newest first, with their lines.
     *
     * @param positive-int $limit  at most this many orders
     * @param OrderId|null $before continue with the orders older than this one (the previous page's last)
     *
     * @return list<Order>
     */
    public function search(OrderFilter $filter, int $limit, ?OrderId $before = null): array;
}
