<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Domain\Inventory;

use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Inventory\StockItem;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class StockItemTest extends TestCase
{
    #[Test]
    public function a_new_stock_item_belongs_to_its_product_and_starts_at_zero(): void
    {
        $product = new Product(
            ProductId::generate(),
            Sku::fromString('TSH-BLK-M'),
            'Black T-shirt',
            new Money(1999, 'EUR'),
            new Category(CategoryId::generate(), 'Clothing'),
        );

        $stockItem = new StockItem($product);

        self::assertSame($product, $stockItem->product());
        self::assertSame($product->id()->value, $stockItem->productId()->value);
        self::assertSame(0, $stockItem->onHand());
        self::assertSame(0, $stockItem->reserved());
        self::assertSame(0, $stockItem->available());
    }
}
