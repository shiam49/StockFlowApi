<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Product;

use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;

/**
 * Use case: deactivate a product (soft delete). The product stays stored
 * and readable, marked inactive. Deactivating an inactive product changes
 * nothing, so repeating the request is safe.
 */
final readonly class DeactivateProduct
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private TransactionManager $transactions,
    ) {}

    /**
     * @throws ProductNotFoundException
     */
    public function handle(ProductId $id): Product
    {
        return $this->transactions->transactional(function () use ($id): Product {
            $product = $this->products->get($id);
            $product->deactivate();

            return $product;
        });
    }
}
