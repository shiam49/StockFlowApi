<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use Makamay\StockFlow\Application\Inventory\StockItemRepositoryInterface;
use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Application\User\AuthenticatedUser;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\Order\OrderLine;
use Makamay\StockFlow\Domain\Order\OrderStatus;
use Makamay\StockFlow\Domain\Product\ProductId;

/**
 * Cancels an order that hasn't been shipped.
 * Releases reserved stock so it can be sold again.
 * Locks the order and stock in one transaction.
 *
 * Refunds are not supported because no payment provider is integrated yet.
 */
final readonly class CancelOrder
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private StockItemRepositoryInterface $stockItems,
        private TransactionManager $transactions,
    ) {}

    /**
     * @param AuthenticatedUser $caller a customer may only cancel their own orders
     * @param string|null       $reason why it is cancelled, if the client gave a reason
     *
     * @throws OrderNotFoundException               also for another customer's order
     * @throws OrderStatusChangeNotAllowedException when the order is shipped or already cancelled
     */
    public function handle(AuthenticatedUser $caller, OrderId $id, ?string $reason = null): Order
    {
        return $this->transactions->transactional(function () use ($caller, $id, $reason): Order {
            $order = $this->orders->getForUpdate($id);

            // Another customer's order is treated as unknown, so its ID reveals nothing.
            if (!$caller->mayActFor($order->customer()->id())) {
                throw OrderNotFoundException::withId($id);
            }

            if (!$order->canMoveTo(OrderStatus::Cancelled)) {
                throw OrderStatusChangeNotAllowedException::for($order, OrderStatus::Cancelled);
            }

            // A draft has nothing reserved; placed and paid orders do.
            if ($order->status()->holdsReservedStock()) {
                $lines = $order->lines();
                $stockItems = $this->stockItems->getManyForUpdate(
                    array_map(static fn(OrderLine $line): ProductId => $line->product()->id(), $lines),
                );

                foreach ($lines as $line) {
                    $stockItems[$line->product()->id()->value]->release($line->quantity());
                }
            }

            $order->cancel($reason);

            return $order;
        });
    }
}
