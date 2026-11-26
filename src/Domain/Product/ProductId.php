<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Product;

use Makamay\StockFlow\Domain\Shared\EntityId;

/**
 * Identifies a product.
 */
final readonly class ProductId extends EntityId
{
    protected static function name(): string
    {
        return 'product';
    }
}
