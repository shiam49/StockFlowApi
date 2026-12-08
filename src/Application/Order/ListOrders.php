<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use Makamay\StockFlow\Application\User\ActingForOtherCustomerException;
use Makamay\StockFlow\Application\User\AuthenticatedUser;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;

/**
 * Lists orders from newest to oldest.
 * Customers see only their own orders; admins can see all orders
 * or filter by customer.
 */
final readonly class ListOrders
{
    public function __construct(
        private OrderRepositoryInterface $orders,
    ) {}

    /**
     * @param positive-int $limit
     *
     * @return list<Order>
     *
     * @throws ActingForOtherCustomerException when a customer filters by another customer
     */
    public function handle(AuthenticatedUser $caller, OrderFilter $filter, int $limit, ?OrderId $before = null): array
    {
        // Without a customer filter, a customer still only sees their own orders.
        $customerId = $filter->customerId ?? $caller->customerId;

        if ($customerId !== null && !$caller->mayActFor($customerId)) {
            throw ActingForOtherCustomerException::create();
        }

        return $this->orders->search(new OrderFilter($customerId, $filter->status), $limit, $before);
    }
}
