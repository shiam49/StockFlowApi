<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Product;

use Makamay\StockFlow\Application\Category\CategoryNotFoundException;
use Makamay\StockFlow\Application\Product\ProductNotFoundException;
use Makamay\StockFlow\Application\Product\UpdateProduct;
use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Tests\Unit\Application\Category\InMemoryCategoryRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The use case with in-memory repositories: no database needed.
 */
final class UpdateProductTest extends TestCase
{
    private InMemoryProductRepository $products;

    private InMemoryCategoryRepository $categories;

    private Category $clothing;

    private Product $product;

    protected function setUp(): void
    {
        $this->products = new InMemoryProductRepository();
        $this->categories = new InMemoryCategoryRepository();
        $this->clothing = new Category(CategoryId::generate(), 'Clothing');
        $this->categories->save($this->clothing);

        $this->product = new Product(ProductId::generate(), Sku::fromString('TSH-BLK-M'), 'Black T-shirt', new Money(1999, 'EUR'), $this->clothing);
        $this->products->save($this->product);
    }

    #[Test]
    public function it_changes_only_what_is_given(): void
    {
        $price = new Money(1499, 'EUR');

        $updated = $this->useCase()->handle($this->product->id(), price: $price);

        self::assertSame($this->product, $updated);
        self::assertSame($price, $updated->price());
        self::assertSame('Black T-shirt', $updated->name());
        self::assertSame($this->clothing, $updated->category());
        self::assertSame('TSH-BLK-M', $updated->sku()->value);
    }

    #[Test]
    public function it_renames_and_moves_the_product_to_another_category(): void
    {
        $sale = new Category(CategoryId::generate(), 'Sale');
        $this->categories->save($sale);

        $updated = $this->useCase()->handle($this->product->id(), name: 'Black T-shirt, size M', categoryId: $sale->id());

        self::assertSame('Black T-shirt, size M', $updated->name());
        self::assertSame($sale, $updated->category());
    }

    #[Test]
    public function an_unknown_product_throws_product_not_found(): void
    {
        $this->expectException(ProductNotFoundException::class);

        $this->useCase()->handle(ProductId::generate(), name: 'Anything');
    }

    #[Test]
    public function an_unknown_category_throws_category_not_found(): void
    {
        $this->expectException(CategoryNotFoundException::class);

        $this->useCase()->handle($this->product->id(), categoryId: CategoryId::generate());
    }

    private function useCase(): UpdateProduct
    {
        // Runs the operation directly; transactions are tested with the real database.
        $transactions = new readonly class implements TransactionManager {
            public function transactional(callable $operation): mixed
            {
                return $operation();
            }
        };

        return new UpdateProduct($this->products, $this->categories, $transactions);
    }
}
