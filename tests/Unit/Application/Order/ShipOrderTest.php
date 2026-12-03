<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Order;

use Makamay\StockFlow\Application\Order\OrderNotFoundException;
use Makamay\StockFlow\Application\Order\OrderStatusChangeNotAllowedException;
use Makamay\StockFlow\Application\Order\ShipOrder;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\Inventory\StockItem;
use Makamay\StockFlow\Domain\Inventory\StockMovement;
use Makamay\StockFlow\Domain\Inventory\StockMovementReason;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\Order\OrderStatus;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Tests\Unit\Application\InMemoryTransactionManager;
use Makamay\StockFlow\Tests\Unit\Application\Inventory\InMemoryStockItemRepository;
use Makamay\StockFlow\Tests\Unit\Application\Inventory\InMemoryStockMovementRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ShipOrderTest extends TestCase
{
    private InMemoryOrderRepository $orders;

    private InMemoryStockItemRepository $stockItems;

    private InMemoryStockMovementRepository $stockMovements;

    private Category $category;

    protected function setUp(): void
    {
        $this->orders = new InMemoryOrderRepository();
        $this->stockItems = new InMemoryStockItemRepository();
        $this->stockMovements = new InMemoryStockMovementRepository();
        $this->category = new Category(CategoryId::generate(), 'Clothing');
    }

    #[Test]
    public function it_ships_a_paid_order_and_removes_its_units_from_stock(): void
    {
        $tshirt = $this->productWithStock('TSH-BLK-M', onHand: 10, reserved: 3);
        $mug = $this->productWithStock('MUG-WHT', onHand: 5, reserved: 5);
        $order = $this->paidOrder([[$tshirt, 3], [$mug, 5]]);

        $shipped = $this->useCase()->handle($order->id());

        self::assertSame($order, $shipped);
        self::assertSame(OrderStatus::Shipped, $order->status());
        $this->assertStock($tshirt, onHand: 7, reserved: 0);
        $this->assertStock($mug, onHand: 0, reserved: 0);
        self::assertSame(
            [[$tshirt->id()->value, -3, 7], [$mug->id()->value, -5, 0]],
            array_map(
                static fn(StockMovement $movement): array => [$movement->productId()->value, $movement->quantityChange(), $movement->onHandAfter()],
                $this->stockMovements->saved,
            ),
        );
        self::assertSame(
            [StockMovementReason::Shipped, StockMovementReason::Shipped],
            array_map(static fn(StockMovement $movement): StockMovementReason => $movement->reason(), $this->stockMovements->saved),
        );
    }

    #[Test]
    public function it_locks_the_order_and_the_stock_sorted_by_product_id(): void
    {
        $first = $this->productWithStock('TSH-BLK-M', onHand: 5, reserved: 1);
        $second = $this->productWithStock('MUG-WHT', onHand: 5, reserved: 1);
        $order = $this->paidOrder([[$second, 1], [$first, 1]]);

        $this->useCase()->handle($order->id());

        self::assertSame([$order->id()->value], $this->orders->lockedOrderIds);
        $expected = [$first->id()->value, $second->id()->value];
        sort($expected);
        self::assertSame($expected, $this->stockItems->lockedProductIds);
    }

    #[Test]
    public function it_refuses_an_order_that_is_not_paid_and_changes_no_stock(): void
    {
        $tshirt = $this->productWithStock('TSH-BLK-M', onHand: 10, reserved: 3);
        $order = $this->paidOrder([[$tshirt, 3]], pay: false);

        try {
            $this->useCase()->handle($order->id());
            self::fail('Expected an OrderStatusChangeNotAllowedException.');
        } catch (OrderStatusChangeNotAllowedException $exception) {
            self::assertSame(
                sprintf('Order "%s" can\'t be shipped: it is placed.', $order->id()->value),
                $exception->getMessage(),
            );
            $this->assertStock($tshirt, onHand: 10, reserved: 3);
            self::assertSame([], $this->stockMovements->saved);
        }
    }

    #[Test]
    public function it_throws_for_an_unknown_order(): void
    {
        $this->expectException(OrderNotFoundException::class);

        $this->useCase()->handle(OrderId::generate());
    }

    private function productWithStock(string $sku, int $onHand, int $reserved): Product
    {
        $product = new Product(ProductId::generate(), Sku::fromString($sku), 'Product ' . $sku, new Money(1000, 'EUR'), $this->category);
        $stockItem = new StockItem($product);
        $stockItem->adjust($onHand, StockMovementReason::Received);
        $stockItem->reserve($reserved);
        $this->stockItems->save($stockItem);

        return $product;
    }

    /**
     * A saved order with these lines, placed and (unless $pay is false) paid.
     * The stock is set up directly, as if PlaceOrder had reserved it.
     *
     * @param list<array{Product, int}> $lines product and quantity
     */
    private function paidOrder(array $lines, bool $pay = true): Order
    {
        $customer = new Customer(CustomerId::generate(), 'Ada Lovelace', Email::fromString('ada@example.com'));
        $order = new Order(OrderId::generate(), $customer, 'EUR');
        foreach ($lines as [$product, $quantity]) {
            $order->addLine($product, $quantity);
        }
        $order->place();
        if ($pay) {
            $order->pay();
        }
        $this->orders->save($order);

        return $order;
    }

    private function assertStock(Product $product, int $onHand, int $reserved): void
    {
        $stockItem = $this->stockItems->get($product->id());

        self::assertSame(
            ['onHand' => $onHand, 'reserved' => $reserved],
            ['onHand' => $stockItem->onHand(), 'reserved' => $stockItem->reserved()],
        );
    }

    private function useCase(): ShipOrder
    {
        return new ShipOrder($this->orders, $this->stockItems, $this->stockMovements, new InMemoryTransactionManager());
    }
}
