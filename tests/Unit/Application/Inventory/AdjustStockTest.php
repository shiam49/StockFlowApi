<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Inventory;

use Makamay\StockFlow\Application\Inventory\AdjustStock;
use Makamay\StockFlow\Application\Inventory\InsufficientStockException;
use Makamay\StockFlow\Application\Inventory\StockItemNotFoundException;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Inventory\StockItem;
use Makamay\StockFlow\Domain\Inventory\StockMovementReason;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Tests\Unit\Application\InMemoryTransactionManager;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AdjustStockTest extends TestCase
{
    private InMemoryStockItemRepository $stockItems;

    private InMemoryStockMovementRepository $movements;

    private StockItem $stockItem;

    protected function setUp(): void
    {
        $this->stockItems = new InMemoryStockItemRepository();
        $this->movements = new InMemoryStockMovementRepository();

        $this->stockItem = new StockItem(new Product(
            ProductId::generate(),
            Sku::fromString('TSH-BLK-M'),
            'Black T-shirt',
            new Money(1999, 'EUR'),
            new Category(CategoryId::generate(), 'Clothing'),
        ));
        $this->stockItems->save($this->stockItem);
    }

    #[Test]
    public function it_adds_units_and_saves_the_movement(): void
    {
        $movement = $this->useCase()->handle($this->stockItem->productId(), 10, StockMovementReason::Received);

        self::assertSame(10, $this->stockItem->onHand());
        self::assertSame(10, $movement->onHandAfter());
        self::assertSame(StockMovementReason::Received, $movement->reason());
        self::assertSame([$movement], $this->movements->saved);
    }

    #[Test]
    public function it_locks_the_stock_item_while_changing_it(): void
    {
        $this->useCase()->handle($this->stockItem->productId(), 10, StockMovementReason::Received);

        self::assertSame([$this->stockItem->productId()->value], $this->stockItems->lockedProductIds);
    }

    #[Test]
    public function it_removes_units(): void
    {
        $this->stockItem->adjust(10, StockMovementReason::Received);

        $movement = $this->useCase()->handle($this->stockItem->productId(), -4, StockMovementReason::Damaged);

        self::assertSame(6, $this->stockItem->onHand());
        self::assertSame(-4, $movement->quantityChange());
    }

    #[Test]
    public function it_refuses_to_remove_more_than_is_available_and_saves_nothing(): void
    {
        $this->stockItem->adjust(2, StockMovementReason::Received);

        try {
            $this->useCase()->handle($this->stockItem->productId(), -5, StockMovementReason::Damaged);
            self::fail('Expected an InsufficientStockException.');
        } catch (InsufficientStockException $exception) {
            self::assertSame(
                sprintf('Cannot remove 5 units of product "%s": only 2 are available.', $this->stockItem->productId()->value),
                $exception->getMessage(),
            );
            self::assertSame(2, $this->stockItem->onHand());
            self::assertSame([], $this->movements->saved);
        }
    }

    #[Test]
    public function it_throws_for_an_unknown_product(): void
    {
        $this->expectException(StockItemNotFoundException::class);

        $this->useCase()->handle(ProductId::generate(), 1, StockMovementReason::Received);
    }

    private function useCase(): AdjustStock
    {
        return new AdjustStock($this->stockItems, $this->movements, new InMemoryTransactionManager());
    }
}
