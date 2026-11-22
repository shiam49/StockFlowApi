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
}
