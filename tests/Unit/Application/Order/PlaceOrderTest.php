<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Order;

use Makamay\StockFlow\Application\Order\InsufficientStockForOrderException;
use Makamay\StockFlow\Application\Order\OrderNotFoundException;
use Makamay\StockFlow\Application\Order\OrderStatusChangeNotAllowedException;
use Makamay\StockFlow\Application\Order\PlaceOrder;
use Makamay\StockFlow\Application\User\AuthenticatedUser;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\Inventory\StockItem;
use Makamay\StockFlow\Domain\Inventory\StockMovementReason;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\Order\OrderStatus;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Domain\User\UserId;
use Makamay\StockFlow\Tests\Unit\Application\InMemoryTransactionManager;
use Makamay\StockFlow\Tests\Unit\Application\Inventory\InMemoryStockItemRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Uses in-memory repositories, so no database is needed.
 * Real row locks require MySQL; here we only track getForUpdate() calls.
 */
final class PlaceOrderTest extends TestCase
{
    private InMemoryOrderRepository $orders;

    private InMemoryStockItemRepository $stockItems;

    private Customer $customer;

    private Category $category;

    protected function setUp(): void
    {
        $this->orders = new InMemoryOrderRepository();
        $this->stockItems = new InMemoryStockItemRepository();
        $this->customer = new Customer(CustomerId::generate(), 'Ada Lovelace', Email::fromString('ada@example.com'));
        $this->category = new Category(CategoryId::generate(), 'Clothing');
    }

    #[Test]
    public function it_places_the_order_and_reserves_the_stock_of_every_line(): void
    {
        $tshirt = $this->productWithStock('TSH-BLK-M', 10);
        $mug = $this->productWithStock('MUG-WHT', 5);
        $order = $this->order([[$tshirt, 3], [$mug, 5]]);

        $placed = $this->useCase()->handle(self::admin(), $order->id());

        self::assertSame($order, $placed);
        self::assertSame(OrderStatus::Placed, $order->status());
        self::assertSame([$order->id()->value], $this->orders->lockedOrderIds);
        $this->assertStock($tshirt, onHand: 10, reserved: 3);
        $this->assertStock($mug, onHand: 5, reserved: 5);
    }

    #[Test]
    public function it_locks_the_stock_items_sorted_by_product_id(): void
    {
        $first = $this->productWithStock('TSH-BLK-M', 10);
        $second = $this->productWithStock('MUG-WHT', 10);
        $third = $this->productWithStock('CAP-RED', 10);
        $order = $this->order([[$third, 1], [$first, 1], [$second, 1]]);

        $this->useCase()->handle(self::admin(), $order->id());

        $expected = [$first->id()->value, $second->id()->value, $third->id()->value];
        sort($expected);
        self::assertSame($expected, $this->stockItems->lockedProductIds);
    }

    #[Test]
    public function it_reports_every_short_line_by_its_position_and_reserves_nothing(): void
    {
        $tshirt = $this->productWithStock('TSH-BLK-M', 2);
        $mug = $this->productWithStock('MUG-WHT', 5);
        $cap = $this->productWithStock('CAP-RED', 0);
        $order = $this->order([[$tshirt, 5], [$mug, 1], [$cap, 1]]);

        try {
            $this->useCase()->handle(self::admin(), $order->id());
            self::fail('Expected an InsufficientStockForOrderException.');
        } catch (InsufficientStockForOrderException $exception) {
            self::assertSame('Not enough stock to place the order.', $exception->getMessage());
            self::assertSame([
                0 => 'Requested 5, only 2 available.',
                2 => 'Requested 1, only 0 available.',
            ], $exception->problems());
            self::assertSame(OrderStatus::Draft, $order->status());
            $this->assertStock($tshirt, onHand: 2, reserved: 0);
            $this->assertStock($mug, onHand: 5, reserved: 0);
        }
    }

    #[Test]
    public function it_refuses_an_order_that_is_not_a_draft_and_reserves_nothing_more(): void
    {
        $tshirt = $this->productWithStock('TSH-BLK-M', 10);
        $order = $this->order([[$tshirt, 3]]);
        $this->useCase()->handle(self::admin(), $order->id());

        try {
            $this->useCase()->handle(self::admin(), $order->id());
            self::fail('Expected an OrderStatusChangeNotAllowedException.');
        } catch (OrderStatusChangeNotAllowedException $exception) {
            self::assertSame(
                sprintf('Order "%s" can\'t be placed: it is placed.', $order->id()->value),
                $exception->getMessage(),
            );
            $this->assertStock($tshirt, onHand: 10, reserved: 3);
        }
    }

    #[Test]
    public function it_throws_for_an_unknown_order(): void
    {
        $this->expectException(OrderNotFoundException::class);

        $this->useCase()->handle(self::admin(), OrderId::generate());
    }

    #[Test]
    public function a_customer_may_place_their_own_order(): void
    {
        $order = $this->order([[$this->productWithStock('TSH-BLK-M', 10), 2]]);

        $this->useCase()->handle(AuthenticatedUser::customer(UserId::generate(), $this->customer->id()), $order->id());

        self::assertSame(OrderStatus::Placed, $order->status());
    }

    #[Test]
    public function another_customers_order_is_not_found_and_nothing_is_reserved(): void
    {
        $tshirt = $this->productWithStock('TSH-BLK-M', 10);
        $order = $this->order([[$tshirt, 2]]);
        $otherCustomer = AuthenticatedUser::customer(UserId::generate(), CustomerId::generate());

        try {
            $this->useCase()->handle($otherCustomer, $order->id());
            self::fail('Expected an OrderNotFoundException.');
        } catch (OrderNotFoundException $exception) {
            self::assertSame(sprintf('Order "%s" was not found.', $order->id()->value), $exception->getMessage());
        }

        self::assertSame(OrderStatus::Draft, $order->status());
        $this->assertStock($tshirt, onHand: 10, reserved: 0);
    }

    private function productWithStock(string $sku, int $onHand): Product
    {
        $product = new Product(ProductId::generate(), Sku::fromString($sku), 'Product ' . $sku, new Money(1000, 'EUR'), $this->category);
        $stockItem = new StockItem($product);
        if ($onHand > 0) {
            $stockItem->adjust($onHand, StockMovementReason::Received);
        }
        $this->stockItems->save($stockItem);

        return $product;
    }

    /**
     * A saved draft order with these lines.
     *
     * @param list<array{Product, int}> $lines product and quantity
     */
    private function order(array $lines): Order
    {
        $order = new Order(OrderId::generate(), $this->customer, 'EUR');
        foreach ($lines as [$product, $quantity]) {
            $order->addLine($product, $quantity);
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

    private static function admin(): AuthenticatedUser
    {
        return AuthenticatedUser::admin(UserId::generate());
    }

    private function useCase(): PlaceOrder
    {
        return new PlaceOrder($this->orders, $this->stockItems, new InMemoryTransactionManager());
    }
}
