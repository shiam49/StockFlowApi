<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use Makamay\StockFlow\Application\User\AuthenticatedUser;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;

/**
 * Read one order. A customer only sees their own orders.
 */
final readonly class GetOrder
{
    public function __construct(
        private OrderRepositoryInterface $orders,
    ) {}

    /**
     * @throws OrderNotFoundException also for another customer's order
     */
    public function handle(AuthenticatedUser $caller, OrderId $id): Order
    {
        $order = $this->orders->get($id);

        // Another customer's order is treated as unknown.
        if (!$caller->mayActFor($order->customer()->id())) {
            throw OrderNotFoundException::withId($id);
        }

        return $order;
    }
}
