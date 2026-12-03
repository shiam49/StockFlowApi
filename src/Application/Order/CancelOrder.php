<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use Makamay\StockFlow\Application\Inventory\StockItemRepositoryInterface;
use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\Order\OrderLine;
use Makamay\StockFlow\Domain\Order\OrderStatus;
use Makamay\StockFlow\Domain\Product\ProductId;

/**
 * Use case: cancel an order that isn't shipped yet. If it holds reserved
 * stock (placed or paid), that stock is released, so it can be sold again.
 * All in one transaction, with the order and its stock locked.
 *
 * Refunding a paid order is outside this API: there is no payment provider.
 */
final readonly class CancelOrder
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private StockItemRepositoryInterface $stockItems,
        private TransactionManager $transactions,
    ) {}

    /**
     * @param string|null $reason why it is cancelled, if the client gave a reason
     *
     * @throws OrderNotFoundException
     * @throws OrderStatusChangeNotAllowedException when the order is shipped or already cancelled
     */
    public function handle(OrderId $id, ?string $reason = null): Order
    {
        return $this->transactions->transactional(function () use ($id, $reason): Order {
            $order = $this->orders->getForUpdate($id);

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
