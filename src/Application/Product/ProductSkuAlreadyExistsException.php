<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Product;

use Makamay\StockFlow\Application\Exception\ConflictException;
use Makamay\StockFlow\Domain\Product\Sku;

final class ProductSkuAlreadyExistsException extends ConflictException
{
    public static function withSku(Sku $sku): self
    {
        return new self(sprintf('A product with SKU "%s" already exists.', $sku->value));
    }
}
