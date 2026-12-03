<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Order;

use Makamay\StockFlow\Application\Order\OrderNotFoundException;
use Makamay\StockFlow\Application\Order\OrderStatusChangeNotAllowedException;
use Makamay\StockFlow\Application\Order\PayOrder;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\Order\OrderStatus;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Tests\Unit\Application\InMemoryTransactionManager;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PayOrderTest extends TestCase
{
    private InMemoryOrderRepository $orders;

    protected function setUp(): void
    {
        $this->orders = new InMemoryOrderRepository();
    }

    #[Test]
    public function it_marks_a_placed_order_as_paid(): void
    {
        $order = $this->savedOrder();
        $order->place();

        $paid = $this->useCase()->handle($order->id());

        self::assertSame($order, $paid);
        self::assertSame(OrderStatus::Paid, $order->status());
        self::assertSame([$order->id()->value], $this->orders->lockedOrderIds);
    }

    #[Test]
    public function it_refuses_an_order_that_is_not_placed(): void
    {
        $order = $this->savedOrder();

        try {
            $this->useCase()->handle($order->id());
            self::fail('Expected an OrderStatusChangeNotAllowedException.');
        } catch (OrderStatusChangeNotAllowedException $exception) {
            self::assertSame(
                sprintf('Order "%s" can\'t be paid: it is draft.', $order->id()->value),
                $exception->getMessage(),
            );
            self::assertSame(OrderStatus::Draft, $order->status());
        }
    }

    #[Test]
    public function it_throws_for_an_unknown_order(): void
    {
        $this->expectException(OrderNotFoundException::class);

        $this->useCase()->handle(OrderId::generate());
    }

    private function savedOrder(): Order
    {
        $customer = new Customer(CustomerId::generate(), 'Ada Lovelace', Email::fromString('ada@example.com'));
        $category = new Category(CategoryId::generate(), 'Clothing');
        $product = new Product(ProductId::generate(), Sku::fromString('TSH-BLK-M'), 'T-shirt', new Money(1999, 'EUR'), $category);

        $order = new Order(OrderId::generate(), $customer, 'EUR');
        $order->addLine($product, 1);
        $this->orders->save($order);

        return $order;
    }

    private function useCase(): PayOrder
    {
        return new PayOrder($this->orders, new InMemoryTransactionManager());
    }
}
