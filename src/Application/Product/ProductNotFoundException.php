<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Product;

use Makamay\StockFlow\Domain\Product\ProductId;
use RuntimeException;

final class ProductNotFoundException extends RuntimeException
{
    public static function withId(ProductId $id): self
    {
        return new self(sprintf('Product "%s" was not found.', $id->value));
    }
}
