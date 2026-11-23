<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Product;

use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;

/**
 * Stores and loads products. Use cases depend on this interface;
 * Infrastructure provides the implementation.
 */
interface ProductRepositoryInterface
{
    public function save(Product $product): void;

    /**
     * @throws ProductNotFoundException
     */
    public function get(ProductId $id): Product;

    public function existsWithSku(Sku $sku): bool;

    /**
     * At most $limit products that match the filter, oldest first (UUID v7
     * IDs are ordered by creation time). With $after, only products created
     * after that one: the next page of a list.
     *
     * @param positive-int $limit
     *
     * @return list<Product>
     */
    public function search(ProductFilter $filter, int $limit, ?ProductId $after = null): array;
}
