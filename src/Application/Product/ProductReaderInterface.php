<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Product;

use Makamay\StockFlow\Domain\Product\ProductId;

/**
 * Reads one product for display. Returns plain data (ProductViewDto), never
 * the entity, so an implementation may serve it from a cache.
 */
interface ProductReaderInterface
{
    /**
     * @throws ProductNotFoundException when no product has the ID
     */
    public function get(ProductId $id): ProductViewDto;
}
