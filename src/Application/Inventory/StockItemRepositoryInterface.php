<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Inventory;

use Makamay\StockFlow\Domain\Inventory\StockItem;
use Makamay\StockFlow\Domain\Product\ProductId;

/**
 * Stores and loads the stock item of each product.
 */
interface StockItemRepositoryInterface
{
    public function save(StockItem $stockItem): void;

    /**
     * @throws StockItemNotFoundException
     */
    public function get(ProductId $productId): StockItem;

    /**
     * Loads the stock item and locks it until the surrounding transaction
     * ends, so a second request that changes the same stock waits instead
     * of overwriting this one's result. Call it only inside
     * TransactionManager::transactional().
     *
     * @throws StockItemNotFoundException
     */
    public function getForUpdate(ProductId $productId): StockItem;
}
