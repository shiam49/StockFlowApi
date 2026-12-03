<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use Makamay\StockFlow\Application\Inventory\StockItemRepositoryInterface;
use Makamay\StockFlow\Application\Inventory\StockMovementRepositoryInterface;
use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\Order\OrderLine;
use Makamay\StockFlow\Domain\Order\OrderStatus;
use Makamay\StockFlow\Domain\Product\ProductId;

/**
 * Use case: ship a paid order. Its reserved units leave the warehouse: for
 * every line, on hand and reserved go down and a "shipped" stock movement is
 * recorded. All in one transaction, with the order and its stock locked.
 */
final readonly class ShipOrder
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private StockItemRepositoryInterface $stockItems,
        private StockMovementRepositoryInterface $stockMovements,
        private TransactionManager $transactions,
    ) {}

    /**
     * @throws OrderNotFoundException
     * @throws OrderStatusChangeNotAllowedException when the order is not paid
     */
    public function handle(OrderId $id): Order
    {
        return $this->transactions->transactional(function () use ($id): Order {
            $order = $this->orders->getForUpdate($id);

            if (!$order->canMoveTo(OrderStatus::Shipped)) {
                throw OrderStatusChangeNotAllowedException::for($order, OrderStatus::Shipped);
            }

            $lines = $order->lines();
            $stockItems = $this->stockItems->getManyForUpdate(
                array_map(static fn(OrderLine $line): ProductId => $line->product()->id(), $lines),
            );

            foreach ($lines as $line) {
                $stockItem = $stockItems[$line->product()->id()->value];
                $this->stockMovements->save($stockItem->ship($line->quantity()));
            }

            $order->ship();

            return $order;
        });
    }
}
