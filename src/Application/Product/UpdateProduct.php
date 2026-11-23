<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Product;

use Makamay\StockFlow\Application\Category\CategoryNotFoundException;
use Makamay\StockFlow\Application\Category\CategoryRepositoryInterface;
use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Shared\Money;

/**
 * Use case: change a product's name, price and/or category. A null
 * argument leaves that detail unchanged. The SKU can't be changed.
 */
final readonly class UpdateProduct
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private CategoryRepositoryInterface $categories,
        private TransactionManager $transactions,
    ) {}

    /**
     * @throws ProductNotFoundException
     * @throws CategoryNotFoundException
     */
    public function handle(ProductId $id, ?string $name = null, ?Money $price = null, ?CategoryId $categoryId = null): Product
    {
        return $this->transactions->transactional(function () use ($id, $name, $price, $categoryId): Product {
            $product = $this->products->get($id);

            if ($name !== null) {
                $product->rename($name);
            }

            if ($price !== null) {
                $product->changePrice($price);
            }

            if ($categoryId !== null) {
                $product->moveToCategory($this->categories->get($categoryId));
            }

            // The product is already managed; the transaction writes the changes.
            return $product;
        });
    }
}
