<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\Order\OrderStatus;

/**
 * Use case: record that a placed order has been paid. There is no payment
 * provider yet; this only moves the order to "paid".
 */
final readonly class PayOrder
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private TransactionManager $transactions,
    ) {}

    /**
     * @throws OrderNotFoundException
     * @throws OrderStatusChangeNotAllowedException when the order is not placed
     */
    public function handle(OrderId $id): Order
    {
        return $this->transactions->transactional(function () use ($id): Order {
            // Locked, so two requests changing the same order run one after the other.
            $order = $this->orders->getForUpdate($id);

            if (!$order->canMoveTo(OrderStatus::Paid)) {
                throw OrderStatusChangeNotAllowedException::for($order, OrderStatus::Paid);
            }

            $order->pay();

            return $order;
        });
    }
}
