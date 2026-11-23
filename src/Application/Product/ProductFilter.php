<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Product;

use Makamay\StockFlow\Domain\Category\CategoryId;

/**
 * Which products to list. A null value means "don't filter on this".
 */
final readonly class ProductFilter
{
    public function __construct(
        public ?CategoryId $categoryId = null,
        public ?bool $active = null,
    ) {}
}
