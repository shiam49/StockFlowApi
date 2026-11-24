<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Product;

use Makamay\StockFlow\Domain\Product\ProductId;

/**
 * Reads the product from the repository (MySQL) and turns it into a view.
 */
final readonly class ProductReader implements ProductReaderInterface
{
    public function __construct(
        private ProductRepositoryInterface $products,
    ) {}

    public function get(ProductId $id): ProductViewDto
    {
        return ProductViewDto::fromProduct($this->products->get($id));
    }
}
