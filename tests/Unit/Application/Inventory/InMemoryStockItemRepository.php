<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Inventory;

use Makamay\StockFlow\Application\Inventory\StockItemNotFoundException;
use Makamay\StockFlow\Application\Inventory\StockItemRepositoryInterface;
use Makamay\StockFlow\Domain\Inventory\StockItem;
use Makamay\StockFlow\Domain\Product\ProductId;

/**
 * Keeps stock items in an array, for unit tests of use cases.
 */
final class InMemoryStockItemRepository implements StockItemRepositoryInterface
{
    /** @var list<StockItem> */
    public array $saved = [];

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
}
