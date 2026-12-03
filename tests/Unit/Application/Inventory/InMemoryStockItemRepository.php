<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Inventory;

use Makamay\StockFlow\Application\Inventory\StockItemNotFoundException;
use Makamay\StockFlow\Application\Inventory\StockItemRepositoryInterface;
use Makamay\StockFlow\Domain\Inventory\StockItem;
use Makamay\StockFlow\Domain\Product\ProductId;

/**
 * Stores stock items for unit tests.
 * getForUpdate() does not lock anything. It only records
 * the product ID so tests can check which product was requested.
 */
final class InMemoryStockItemRepository implements StockItemRepositoryInterface
{
    /** @var list<StockItem> */
    public array $saved = [];

    /** @var list<string> product IDs passed to getForUpdate() */
    public array $lockedProductIds = [];

    public function save(StockItem $stockItem): void
    {
        $this->saved[] = $stockItem;
    }

    public function get(ProductId $productId): StockItem
    {
        foreach ($this->saved as $stockItem) {
            if ($stockItem->productId()->value === $productId->value) {
                return $stockItem;
            }
        }

        throw StockItemNotFoundException::forProduct($productId);
    }

    public function getForUpdate(ProductId $productId): StockItem
    {
        $this->lockedProductIds[] = $productId->value;

        return $this->get($productId);
    }

    public function getManyForUpdate(array $productIds): array
    {
        usort($productIds, static fn(ProductId $a, ProductId $b): int => strcmp($a->value, $b->value));

        $stockItems = [];
        foreach ($productIds as $productId) {
            $stockItems[$productId->value] = $this->getForUpdate($productId);
        }

        return $stockItems;
    }
}
