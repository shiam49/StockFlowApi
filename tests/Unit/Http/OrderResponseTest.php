<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Http\Api\Response\OrderResponse;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class OrderResponseTest extends TestCase
{
    #[Test]
    public function it_has_the_order_its_lines_and_the_total(): void
    {
        $customer = new Customer(CustomerId::generate(), 'Ada Lovelace', Email::fromString('ada@example.com'));
        $category = new Category(CategoryId::generate(), 'Clothing');
        $tshirt = new Product(ProductId::generate(), Sku::fromString('TSH-BLK-M'), 'Black T-shirt', new Money(1999, 'EUR'), $category);
        $mug = new Product(ProductId::generate(), Sku::fromString('MUG-WHT'), 'White mug', new Money(850, 'EUR'), $category);
        $order = new Order(OrderId::generate(), $customer, 'EUR');
        $order->addLine($tshirt, 2);
        $order->addLine($mug, 1);

        self::assertSame([
            'id' => $order->id()->value,
            'customerId' => $customer->id()->value,
            'status' => 'draft',
            'currency' => 'EUR',
            'createdAt' => $order->createdAt()->format(DATE_ATOM),
            'cancelReason' => null,
            'lines' => [
                [
                    'productId' => $tshirt->id()->value,
                    'quantity' => 2,
                    'unitPrice' => ['amount' => 1999, 'currency' => 'EUR'],
                    'total' => ['amount' => 3998, 'currency' => 'EUR'],
                ],
                [
                    'productId' => $mug->id()->value,
                    'quantity' => 1,
                    'unitPrice' => ['amount' => 850, 'currency' => 'EUR'],
                    'total' => ['amount' => 850, 'currency' => 'EUR'],
                ],
            ],
            'total' => ['amount' => 4848, 'currency' => 'EUR'],
        ], OrderResponse::fromOrder($order));
        self::assertStringEndsWith('+00:00', $order->createdAt()->format(DATE_ATOM));
    }
}
