<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use Makamay\StockFlow\Application\Inventory\StockItemRepositoryInterface;
use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Domain\Inventory\StockItem;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\Order\OrderLine;

/**
 * Place a draft order and reserve stock for all items in one transaction.
 * Either everything succeeds or nothing is saved.
 *
 * Concurrency: Lock the order and stock rows until commit.
 * Other requests must wait and will see the existing reservation,
 * preventing the same stock from being reserved twice.
 */
final readonly class PlaceOrder
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private StockItemRepositoryInterface $stockItems,
        private TransactionManager $transactions,
    ) {}

    /**
     * @throws OrderNotFoundException
     * @throws OrderCannotBePlacedException        when the order is not a draft
     * @throws InsufficientStockForOrderException when a line asks for more than is available
     */
    public function handle(OrderId $id): Order
    {
        return $this->transactions->transactional(function () use ($id): Order {
            // Lock the order first: a second request placing the same order
            // waits here and then sees that it is no longer a draft.
            $order = $this->orders->getForUpdate($id);

            if (!$order->canBePlaced()) {
                throw OrderCannotBePlacedException::notDraft($order);
            }

            $lines = $order->lines();
            $stockItems = $this->lockStockItems($lines);

            // Check every line before reserving anything, so the client
            // learns about all short lines at once.
            $problems = [];
            foreach ($lines as $position => $line) {
                $stockItem = $stockItems[$position];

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

            foreach ($lines as $position => $line) {
                $stockItems[$position]->reserve($line->quantity());
            }

            $order->place();

            return $order;
        });
    }

    /**
     * Locks the stock item of every line, always in the same order: sorted
     * by product ID. If one order locked product 1 then 2 while another
     * locked 2 then 1, each could end up waiting for the other (a deadlock).
     *
     * @param list<OrderLine> $lines
     *
     * @return array<int, StockItem> stock item per line position
     */
    private function lockStockItems(array $lines): array
    {
        $sorted = $lines;
        uasort(
            $sorted,
            static fn(OrderLine $a, OrderLine $b): int => strcmp($a->product()->id()->value, $b->product()->id()->value),
        );

        $stockItems = [];
        foreach ($sorted as $position => $line) {
            $stockItems[$position] = $this->stockItems->getForUpdate($line->product()->id());
        }

        return $stockItems;
    }
}
