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
  * Place a draft order and reserve stock for all items in one transaction.
 * Either everything succeeds or nothing is saved.
 *
 * Concurrency: Lock the order and stock rows until commit.
 * Other requests must wait and will see the existing reservation,
 * preventing the same stock from being reserved twice.
 * getManyForUpdate() locks the stock items sorted by
 * product ID, so two orders sharing products can't deadlock.
 */
final readonly class PlaceOrder
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private StockItemRepositoryInterface $stockItems,
        private TransactionManager $transactions,
    ) {}

    /**
     * @param AuthenticatedUser $caller a customer may only place their own orders
     *
     * @throws OrderNotFoundException
     * @throws OrderStatusChangeNotAllowedException when the order is not a draft
     * @throws InsufficientStockForOrderException   when a line asks for more than is available
     */
    public function handle(AuthenticatedUser $caller, OrderId $id): Order
    {
        return $this->transactions->transactional(function () use ($caller, $id): Order {
            // Lock the order first: a second request placing the same order
            // waits here and then sees that it is no longer a draft.
            $order = $this->orders->getForUpdate($id);

            // Another customer's order is treated as unknown.
            if (!$caller->mayActFor($order->customer()->id())) {
                throw OrderNotFoundException::withId($id);
            }

            if (!$order->canMoveTo(OrderStatus::Placed)) {
                throw OrderStatusChangeNotAllowedException::for($order, OrderStatus::Placed);
            }

            $lines = $order->lines();
            $stockItems = $this->stockItems->getManyForUpdate(
                array_map(static fn(OrderLine $line): ProductId => $line->product()->id(), $lines),
            );

            // Check every line before reserving anything, so the client
            // learns about all short lines at once.
            $problems = [];
            foreach ($lines as $position => $line) {
                $stockItem = $stockItems[$line->product()->id()->value];

                if (!$stockItem->canReserve($line->quantity())) {
                    $problems[$position] = sprintf(
                        'Requested %d, only %d available.',
                        $line->quantity(),
                        $stockItem->available(),
                    );
                }
            }

            if ($problems !== []) {
                throw InsufficientStockForOrderException::withProblems($problems);
            }

            foreach ($lines as $line) {
                $stockItems[$line->product()->id()->value]->reserve($line->quantity());
            }

            $order->place();

            return $order;
        });
    }
}
