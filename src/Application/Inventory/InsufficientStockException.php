<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Inventory;

use Makamay\StockFlow\Application\Exception\ConflictException;
use Makamay\StockFlow\Domain\Product\ProductId;

final class InsufficientStockException extends ConflictException
{
    public static function forProduct(ProductId $productId, int $requested, int $available): self
    {
        return new self(sprintf(
            'Cannot remove %d units of product "%s": only %d are available.',
            $requested,
            $productId->value,
            $available,
        ));
    }
}
