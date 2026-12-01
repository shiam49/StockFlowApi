<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Order;

use InvalidArgumentException;
use Makamay\StockFlow\Domain\Product\Product;

final class ProductCannotBeOrderedException extends InvalidArgumentException
{
    public static function inactive(Product $product): self
    {
        return new self(sprintf('Product "%s" is not available.', $product->sku()->value));
    }

    public static function otherCurrency(Product $product, string $orderCurrency): self
    {
        return new self(sprintf(
            'Product "%s" is priced in %s, but the order is in %s.',
            $product->sku()->value,
            $product->price()->currency,
            $orderCurrency,
        ));
    }
}
