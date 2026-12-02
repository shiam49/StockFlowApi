<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Order;

use Makamay\StockFlow\Application\Order\OrderNotFoundException;
use Makamay\StockFlow\Application\Order\OrderRepositoryInterface;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;

/**
 * Keeps orders in an array, for unit tests of use cases. There is no real
 * lock: getForUpdate() records the order ID, so tests can check that a use
 * case asked for one.
 */
final class InMemoryOrderRepository implements OrderRepositoryInterface
{
    /** @var list<Order> */
    public array $saved = [];

    /** @var list<string> order IDs passed to getForUpdate() */
    public array $lockedOrderIds = [];

    public function save(Order $order): void
    {
        $this->saved[] = $order;
    }

    public function get(OrderId $id): Order
    {
        foreach ($this->saved as $order) {
            if ($order->id()->value === $id->value) {
                return $order;
            }
        }

        throw OrderNotFoundException::withId($id);
    }

    public function getForUpdate(OrderId $id): Order
    {
        $this->lockedOrderIds[] = $id->value;

        return $this->get($id);
    }
}
