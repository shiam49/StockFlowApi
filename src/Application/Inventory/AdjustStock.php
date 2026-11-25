<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Inventory;

use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Domain\Inventory\StockMovement;
use Makamay\StockFlow\Domain\Inventory\StockMovementReason;
use Makamay\StockFlow\Domain\Product\ProductId;

/**
 * Use case: add units to a product's stock or remove them, with a reason.
 * The new quantity and the movement for the history are saved together.
 */
final readonly class AdjustStock
{
    public function __construct(
        private StockItemRepositoryInterface $stockItems,
        private StockMovementRepositoryInterface $movements,
        private TransactionManager $transactions,
    ) {}

    /**
     * @param int $quantityChange positive to add units, negative to remove them; not 0
     *
     * @throws StockItemNotFoundException when the product does not exist
     * @throws InsufficientStockException when more units would be removed than are available
     */
    public function handle(ProductId $productId, int $quantityChange, StockMovementReason $reason): StockMovement
    {
        return $this->transactions->transactional(function () use ($productId, $quantityChange, $reason): StockMovement {
            // Locked until commit: Changes to the same product are handled
            // one at a time to avoid overwriting each other.
            $stockItem = $this->stockItems->getForUpdate($productId);

            if (!$stockItem->canAdjustBy($quantityChange)) {
                throw InsufficientStockException::forProduct($productId, -$quantityChange, $stockItem->available());
            }

            $movement = $stockItem->adjust($quantityChange, $reason);
            $this->movements->save($movement);

            return $movement;
        });
    }
}
