<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Product;

use Makamay\StockFlow\Application\Category\CategoryNotFoundException;
use Makamay\StockFlow\Application\Category\CategoryRepositoryInterface;
use Makamay\StockFlow\Application\Inventory\StockItemRepositoryInterface;
use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Inventory\StockItem;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;

/**
 * Use case: create a product in an existing category, with a SKU no other
 * product has. New products are active and get a stock item with
 * quantity 0, saved in the same transaction.
 */
final readonly class CreateProduct
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private StockItemRepositoryInterface $stockItems,
        private CategoryRepositoryInterface $categories,
        private TransactionManager $transactions,
    ) {}

    /**
     * @throws CategoryNotFoundException
     * @throws ProductSkuAlreadyExistsException
     */
    public function handle(Sku $sku, string $name, Money $price, CategoryId $categoryId): Product
    {
        return $this->transactions->transactional(function () use ($sku, $name, $price, $categoryId): Product {
            $category = $this->categories->get($categoryId);

            // The unique index on products.sku is the final guard; this
            // check turns the usual case into a clear 409 instead of a 500.
            if ($this->products->existsWithSku($sku)) {
                throw ProductSkuAlreadyExistsException::withSku($sku);
            }

            $product = new Product(ProductId::generate(), $sku, $name, $price, $category);
            $this->products->save($product);
            $this->stockItems->save(new StockItem($product));

            return $product;
        });
    }
}
