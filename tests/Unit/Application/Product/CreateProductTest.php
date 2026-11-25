<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Product;

use Faker\Factory;
use Makamay\StockFlow\Application\Category\CategoryNotFoundException;
use Makamay\StockFlow\Application\Product\CreateProduct;
use Makamay\StockFlow\Application\Product\ProductSkuAlreadyExistsException;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Tests\Unit\Application\Category\InMemoryCategoryRepository;
use Makamay\StockFlow\Tests\Unit\Application\InMemoryTransactionManager;
use Makamay\StockFlow\Tests\Unit\Application\Inventory\InMemoryStockItemRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The use case with in-memory repositories: no database needed.
 */
final class CreateProductTest extends TestCase
{
    private InMemoryProductRepository $products;

    private InMemoryStockItemRepository $stockItems;

    private InMemoryCategoryRepository $categories;

    private Category $category;

    protected function setUp(): void
    {
        $this->products = new InMemoryProductRepository();
        $this->stockItems = new InMemoryStockItemRepository();
        $this->categories = new InMemoryCategoryRepository();
        $this->category = new Category(CategoryId::generate(), 'Clothing');
        $this->categories->save($this->category);
    }

    #[Test]
    public function it_creates_and_saves_an_active_product_in_the_category(): void
    {
        $faker = Factory::create();
        $sku = Sku::fromString($faker->bothify('SKU-####-??'));
        $name = $faker->sentence(3);
        $price = new Money($faker->numberBetween(100, 100_000), 'EUR');

        $product = $this->useCase()->handle($sku, $name, $price, $this->category->id());

        self::assertSame($sku->value, $product->sku()->value);
        self::assertSame($name, $product->name());
        self::assertSame($price, $product->price());
        self::assertSame($this->category, $product->category());
        self::assertTrue($product->isActive());
        self::assertSame([$product], $this->products->saved);
    }

    #[Test]
    public function it_saves_a_stock_item_with_quantity_zero_for_the_new_product(): void
    {
        $product = $this->useCase()->handle(Sku::fromString('TSH-BLK-M'), 'Black T-shirt', new Money(1999, 'EUR'), $this->category->id());

        self::assertCount(1, $this->stockItems->saved);
        $stockItem = $this->stockItems->get($product->id());
        self::assertSame($product, $stockItem->product());
        self::assertSame(0, $stockItem->onHand());
        self::assertSame(0, $stockItem->reserved());
    }

    #[Test]
    public function it_refuses_an_unknown_category_and_saves_nothing(): void
    {
        try {
            $this->useCase()->handle(Sku::fromString('TSH-BLK-M'), 'Black T-shirt', new Money(1999, 'EUR'), CategoryId::generate());
            self::fail('Expected a CategoryNotFoundException.');
        } catch (CategoryNotFoundException) {
            self::assertSame([], $this->products->saved);
            self::assertSame([], $this->stockItems->saved);
        }
    }

    #[Test]
    public function it_refuses_a_sku_that_already_exists_and_saves_nothing(): void
    {
        $this->products->save(new Product(ProductId::generate(), Sku::fromString('TSH-BLK-M'), 'Black T-shirt', new Money(1999, 'EUR'), $this->category));

        try {
            $this->useCase()->handle(Sku::fromString('tsh-blk-m'), 'Another T-shirt', new Money(2499, 'EUR'), $this->category->id());
            self::fail('Expected a ProductSkuAlreadyExistsException.');
        } catch (ProductSkuAlreadyExistsException) {
            self::assertCount(1, $this->products->saved);
            self::assertSame([], $this->stockItems->saved);
        }
    }

    private function useCase(): CreateProduct
    {
        return new CreateProduct($this->products, $this->stockItems, $this->categories, new InMemoryTransactionManager());
    }
}
