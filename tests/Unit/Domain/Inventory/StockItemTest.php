<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Domain\Inventory;

use DateTimeImmutable;
use InvalidArgumentException;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Inventory\StockItem;
use Makamay\StockFlow\Domain\Inventory\StockMovementReason;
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
        $product = self::product();

        $stockItem = new StockItem($product);

        self::assertSame($product, $stockItem->product());
        self::assertSame($product->id()->value, $stockItem->productId()->value);
        self::assertSame(0, $stockItem->onHand());
        self::assertSame(0, $stockItem->reserved());
        self::assertSame(0, $stockItem->available());
    }

    #[Test]
    public function adding_units_raises_the_quantity_and_returns_the_movement(): void
    {
        $stockItem = new StockItem(self::product());
        $before = new DateTimeImmutable();

        $movement = $stockItem->adjust(10, StockMovementReason::Received);

        self::assertSame(10, $stockItem->onHand());
        self::assertSame(10, $stockItem->available());
        self::assertSame($stockItem->product(), $movement->product());
        self::assertSame(10, $movement->quantityChange());
        self::assertSame(StockMovementReason::Received, $movement->reason());
        self::assertSame(10, $movement->onHandAfter());
        self::assertGreaterThanOrEqual($before, $movement->occurredAt());
        self::assertLessThanOrEqual(new DateTimeImmutable(), $movement->occurredAt());
        self::assertSame('UTC', $movement->occurredAt()->getTimezone()->getName());
    }

    #[Test]
    public function removing_units_lowers_the_quantity(): void
    {
        $stockItem = new StockItem(self::product());
        $stockItem->adjust(10, StockMovementReason::Received);

        $movement = $stockItem->adjust(-3, StockMovementReason::Damaged);

        self::assertSame(7, $stockItem->onHand());
        self::assertSame(-3, $movement->quantityChange());
        self::assertSame(7, $movement->onHandAfter());
    }

    #[Test]
    public function every_available_unit_can_be_removed(): void
    {
        $stockItem = new StockItem(self::product());
        $stockItem->adjust(5, StockMovementReason::Received);

        self::assertTrue($stockItem->canAdjustBy(-5));
        $stockItem->adjust(-5, StockMovementReason::Correction);

        self::assertSame(0, $stockItem->onHand());
    }

    #[Test]
    public function it_refuses_to_remove_more_units_than_are_available(): void
    {
        $stockItem = new StockItem(self::product());
        $stockItem->adjust(2, StockMovementReason::Received);

        self::assertFalse($stockItem->canAdjustBy(-3));

        try {
            $stockItem->adjust(-3, StockMovementReason::Damaged);
            self::fail('Expected an InvalidArgumentException.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Cannot remove 3 units: only 2 are available.', $exception->getMessage());
            self::assertSame(2, $stockItem->onHand());
        }
    }

    #[Test]
    public function it_refuses_a_change_of_zero(): void
    {
        $stockItem = new StockItem(self::product());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The quantity change must not be 0.');

        $stockItem->adjust(0, StockMovementReason::Correction);
    }

    #[Test]
    public function each_movement_gets_its_own_id(): void
    {
        $stockItem = new StockItem(self::product());

        $first = $stockItem->adjust(1, StockMovementReason::Received);
        $second = $stockItem->adjust(1, StockMovementReason::Received);

        self::assertNotSame($first->id()->value, $second->id()->value);
    }

    #[Test]
    public function reserving_holds_units_without_removing_them(): void
    {
        $stockItem = new StockItem(self::product());
        $stockItem->adjust(10, StockMovementReason::Received);

        $stockItem->reserve(3);
        $stockItem->reserve(2);

        self::assertSame(10, $stockItem->onHand());
        self::assertSame(5, $stockItem->reserved());
        self::assertSame(5, $stockItem->available());
    }

    #[Test]
    public function every_available_unit_can_be_reserved(): void
    {
        $stockItem = new StockItem(self::product());
        $stockItem->adjust(4, StockMovementReason::Received);

        self::assertTrue($stockItem->canReserve(4));
        $stockItem->reserve(4);

        self::assertSame(0, $stockItem->available());
    }

    #[Test]
    public function it_refuses_to_reserve_more_units_than_are_available(): void
    {
        $stockItem = new StockItem(self::product());
        $stockItem->adjust(5, StockMovementReason::Received);
        $stockItem->reserve(3);

        self::assertFalse($stockItem->canReserve(3));

        try {
            $stockItem->reserve(3);
            self::fail('Expected an InvalidArgumentException.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Cannot reserve 3 units: only 2 are available.', $exception->getMessage());
            self::assertSame(3, $stockItem->reserved());
        }
    }

    #[Test]
    public function it_refuses_to_reserve_less_than_one_unit(): void
    {
        $stockItem = new StockItem(self::product());
        $stockItem->adjust(5, StockMovementReason::Received);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The quantity to reserve must be at least 1.');

        $stockItem->reserve(0);
    }

    #[Test]
    public function reserved_units_cannot_be_removed(): void
    {
        $stockItem = new StockItem(self::product());
        $stockItem->adjust(5, StockMovementReason::Received);
        $stockItem->reserve(4);

        self::assertTrue($stockItem->canAdjustBy(-1));
        self::assertFalse($stockItem->canAdjustBy(-2));
    }

    #[Test]
    public function shipping_removes_reserved_units_from_stock_and_returns_the_movement(): void
    {
        $stockItem = new StockItem(self::product());
        $stockItem->adjust(10, StockMovementReason::Received);
        $stockItem->reserve(3);

        $movement = $stockItem->ship(3);

        self::assertSame(7, $stockItem->onHand());
        self::assertSame(0, $stockItem->reserved());
        self::assertSame(7, $stockItem->available());
        self::assertSame(-3, $movement->quantityChange());
        self::assertSame(StockMovementReason::Shipped, $movement->reason());
        self::assertSame(7, $movement->onHandAfter());
    }

    #[Test]
    public function it_refuses_to_ship_more_units_than_are_reserved(): void
    {
        $stockItem = new StockItem(self::product());
        $stockItem->adjust(10, StockMovementReason::Received);
        $stockItem->reserve(2);

        try {
            $stockItem->ship(3);
            self::fail('Expected an InvalidArgumentException.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Cannot ship 3 units: only 2 are reserved.', $exception->getMessage());
            self::assertSame(10, $stockItem->onHand());
            self::assertSame(2, $stockItem->reserved());
        }
    }

    #[Test]
    public function it_refuses_to_ship_less_than_one_unit(): void
    {
        $stockItem = new StockItem(self::product());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The quantity to ship must be at least 1.');

        $stockItem->ship(0);
    }

    #[Test]
    public function releasing_makes_reserved_units_available_again(): void
    {
        $stockItem = new StockItem(self::product());
        $stockItem->adjust(10, StockMovementReason::Received);
        $stockItem->reserve(4);

        $stockItem->release(4);

        self::assertSame(10, $stockItem->onHand());
        self::assertSame(0, $stockItem->reserved());
        self::assertSame(10, $stockItem->available());
    }

    #[Test]
    public function it_refuses_to_release_more_units_than_are_reserved_or_less_than_one(): void
    {
        $stockItem = new StockItem(self::product());
        $stockItem->adjust(10, StockMovementReason::Received);
        $stockItem->reserve(2);

        foreach ([[3, 'Cannot release 3 units: only 2 are reserved.'], [0, 'The quantity to release must be at least 1.']] as [$quantity, $message]) {
            try {
                $stockItem->release($quantity);
                self::fail('Expected an InvalidArgumentException.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame($message, $exception->getMessage());
                self::assertSame(2, $stockItem->reserved());
            }
        }
    }

    private static function product(): Product
    {
        return new Product(
            ProductId::generate(),
            Sku::fromString('TSH-BLK-M'),
            'Black T-shirt',
            new Money(1999, 'EUR'),
            new Category(CategoryId::generate(), 'Clothing'),
        );
    }
}
