<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Inventory;

use Makamay\StockFlow\Application\Exception\NotFoundException;
use Makamay\StockFlow\Domain\Product\ProductId;

final class StockItemNotFoundException extends NotFoundException
{
    public static function forProduct(ProductId $productId): self
    {
        return new self(sprintf('No stock was found for product "%s".', $productId->value));
    }
}
