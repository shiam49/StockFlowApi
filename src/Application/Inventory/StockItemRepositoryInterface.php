<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Inventory;

use Makamay\StockFlow\Domain\Inventory\StockItem;
use Makamay\StockFlow\Domain\Product\ProductId;

/**
 * Stores and loads the stock item of each product. Use cases depend on this
 * interface; Infrastructure provides the implementation.
 */
interface StockItemRepositoryInterface
{
    /**
     * Adds the stock item. It is written to the database when the
     * surrounding TransactionManager::transactional() call commits.
     */
    public function save(StockItem $stockItem): void;

    /**
     * @throws StockItemNotFoundException
     */
    public function get(ProductId $productId): StockItem;
}
