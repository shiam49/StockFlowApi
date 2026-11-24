<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Product;

use Makamay\StockFlow\Application\Product\ProductNotFoundException;
use Makamay\StockFlow\Application\Product\ProductReader;
use Makamay\StockFlow\Application\Product\ProductViewDto;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ProductReaderTest extends TestCase
{
    #[Test]
    public function it_returns_a_view_of_the_product_from_the_repository(): void
    {
        $products = new InMemoryProductRepository();
        $product = new Product(
            ProductId::generate(),
            Sku::fromString('TSH-BLK-M'),
            'Black T-shirt, size M',
            new Money(1999, 'EUR'),
            new Category(CategoryId::generate(), 'Clothing'),
        );
        $products->save($product);

        self::assertEquals(ProductViewDto::fromProduct($product), (new ProductReader($products))->get($product->id()));
    }

    #[Test]
    public function an_unknown_id_throws_product_not_found(): void
    {
        $this->expectException(ProductNotFoundException::class);

        (new ProductReader(new InMemoryProductRepository()))->get(ProductId::generate());
    }
}
