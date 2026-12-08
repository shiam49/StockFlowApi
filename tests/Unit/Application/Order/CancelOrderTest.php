<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Order;

use Makamay\StockFlow\Application\Order\CancelOrder;
use Makamay\StockFlow\Application\Order\OrderNotFoundException;
use Makamay\StockFlow\Application\Order\OrderStatusChangeNotAllowedException;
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

final class CancelOrderTest extends TestCase
{
    private InMemoryOrderRepository $orders;

    private InMemoryStockItemRepository $stockItems;

    private Category $category;

    protected function setUp(): void
    {
        $this->orders = new InMemoryOrderRepository();
        $this->stockItems = new InMemoryStockItemRepository();
        $this->category = new Category(CategoryId::generate(), 'Clothing');
    }

    #[Test]
    public function cancelling_a_placed_order_releases_its_reserved_stock(): void
    {
        $tshirt = $this->productWithStock('TSH-BLK-M', onHand: 10, reserved: 3);
        $mug = $this->productWithStock('MUG-WHT', onHand: 5, reserved: 5);
        $order = $this->order([[$tshirt, 3], [$mug, 5]], OrderStatus::Placed);

        $cancelled = $this->useCase()->handle(self::admin(), $order->id(), 'The customer changed their mind.');

        self::assertSame($order, $cancelled);
        self::assertSame(OrderStatus::Cancelled, $order->status());
        self::assertSame('The customer changed their mind.', $order->cancelReason());
        $this->assertStock($tshirt, onHand: 10, reserved: 0);
        $this->assertStock($mug, onHand: 5, reserved: 0);
        self::assertSame([$order->id()->value], $this->orders->lockedOrderIds);
        $expected = [$tshirt->id()->value, $mug->id()->value];
        sort($expected);
        self::assertSame($expected, $this->stockItems->lockedProductIds);
    }

    #[Test]
    public function cancelling_a_paid_order_releases_its_reserved_stock_too(): void
    {
        $tshirt = $this->productWithStock('TSH-BLK-M', onHand: 10, reserved: 3);
        $order = $this->order([[$tshirt, 3]], OrderStatus::Paid);

        $this->useCase()->handle(self::admin(), $order->id());

        self::assertSame(OrderStatus::Cancelled, $order->status());
        self::assertNull($order->cancelReason());
        $this->assertStock($tshirt, onHand: 10, reserved: 0);
    }

    #[Test]
    public function cancelling_a_draft_touches_no_stock(): void
    {
        $tshirt = $this->productWithStock('TSH-BLK-M', onHand: 10, reserved: 0);
        $order = $this->order([[$tshirt, 3]], OrderStatus::Draft);

        $this->useCase()->handle(self::admin(), $order->id());

        self::assertSame(OrderStatus::Cancelled, $order->status());
        self::assertSame([], $this->stockItems->lockedProductIds);
        $this->assertStock($tshirt, onHand: 10, reserved: 0);
    }

    #[Test]
    public function a_cancelled_order_cannot_be_cancelled_again_and_releases_nothing_more(): void
    {
        $tshirt = $this->productWithStock('TSH-BLK-M', onHand: 10, reserved: 5);
        $order = $this->order([[$tshirt, 3]], OrderStatus::Placed);
        $this->useCase()->handle(self::admin(), $order->id());

        try {
            $this->useCase()->handle(self::admin(), $order->id());
            self::fail('Expected an OrderStatusChangeNotAllowedException.');
        } catch (OrderStatusChangeNotAllowedException $exception) {
            self::assertSame(
                sprintf('Order "%s" can\'t be cancelled: it is cancelled.', $order->id()->value),
                $exception->getMessage(),
            );
            // 5 reserved before, 3 released once: another order still holds 2.
            $this->assertStock($tshirt, onHand: 10, reserved: 2);
        }
    }

    #[Test]
    public function it_throws_for_an_unknown_order(): void
    {
        $this->expectException(OrderNotFoundException::class);

        $this->useCase()->handle(self::admin(), OrderId::generate());
    }

    #[Test]
    public function a_customer_may_cancel_their_own_order(): void
    {
        $order = $this->order([[$this->productWithStock('TSH-BLK-M', 10, 2), 2]], OrderStatus::Placed);

        $this->useCase()->handle(AuthenticatedUser::customer(UserId::generate(), $order->customer()->id()), $order->id());

        self::assertSame(OrderStatus::Cancelled, $order->status());
    }

    #[Test]
    public function another_customers_order_is_not_found_and_stays_as_it_was(): void
    {
        $tshirt = $this->productWithStock('TSH-BLK-M', 10, 2);
        $order = $this->order([[$tshirt, 2]], OrderStatus::Placed);
        $otherCustomer = AuthenticatedUser::customer(UserId::generate(), CustomerId::generate());

        try {
            $this->useCase()->handle($otherCustomer, $order->id());
            self::fail('Expected an OrderNotFoundException.');
        } catch (OrderNotFoundException) {
            self::assertSame(OrderStatus::Placed, $order->status());
        }

        $this->assertStock($tshirt, onHand: 10, reserved: 2);
    }

    private function productWithStock(string $sku, int $onHand, int $reserved): Product
    {
        $product = new Product(ProductId::generate(), Sku::fromString($sku), 'Product ' . $sku, new Money(1000, 'EUR'), $this->category);
        $stockItem = new StockItem($product);
        $stockItem->adjust($onHand, StockMovementReason::Received);
        if ($reserved > 0) {
            $stockItem->reserve($reserved);
        }
        $this->stockItems->save($stockItem);

        return $product;
    }

    /**
     * A saved order with these lines, moved to the given status. The stock is
     * set up directly, as if PlaceOrder had reserved it.
     *
     * @param list<array{Product, int}> $lines product and quantity
     */
    private function order(array $lines, OrderStatus $status): Order
    {
        $customer = new Customer(CustomerId::generate(), 'Ada Lovelace', Email::fromString('ada@example.com'));
        $order = new Order(OrderId::generate(), $customer, 'EUR');
        foreach ($lines as [$product, $quantity]) {
            $order->addLine($product, $quantity);
        }
        if ($status !== OrderStatus::Draft) {
            $order->place();
        }
        if ($status === OrderStatus::Paid) {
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

    private static function admin(): AuthenticatedUser
    {
        return AuthenticatedUser::admin(UserId::generate());
    }

    private function useCase(): CancelOrder
    {
        return new CancelOrder($this->orders, $this->stockItems, new InMemoryTransactionManager());
    }
}
