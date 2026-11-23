<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Product;

use Makamay\StockFlow\Application\Exception\NotFoundException;
use Makamay\StockFlow\Domain\Product\ProductId;

final class ProductNotFoundException extends NotFoundException
{
    public static function withId(ProductId $id): self
    {
        return new self(sprintf('Product "%s" was not found.', $id->value));
    }
}
