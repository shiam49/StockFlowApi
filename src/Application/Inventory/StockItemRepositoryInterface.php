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

    /**
     * Loads the stock item and locks it until the surrounding transaction
     * ends, so a second request that changes the same stock waits instead
     * of overwriting this one's result. Call it only inside
     * TransactionManager::transactional().
     *
     * @throws StockItemNotFoundException
     */
    public function getForUpdate(ProductId $productId): StockItem;

    /**
     * Like getForUpdate(), for several products. The rows are always locked
     * in the same order (sorted by product ID): if one request locked
     * product 1 then 2 while another locked 2 then 1, each could end up
     * waiting for the other (a deadlock).
     *
     * @param list<ProductId> $productIds
     *
     * @return array<string, StockItem> by product ID value
     *
     * @throws StockItemNotFoundException
     */
    public function getManyForUpdate(array $productIds): array;
}
