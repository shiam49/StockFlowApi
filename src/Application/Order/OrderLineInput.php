<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use Makamay\StockFlow\Domain\Product\ProductId;

/**
 * One requested line of a new order: which product, how many units.
 */
final readonly class OrderLineInput
{
    public function __construct(
        public ProductId $productId,
        public int $quantity,
    ) {}
}
