<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Domain\Order;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\Order\OrderStatus;
use Makamay\StockFlow\Domain\Order\ProductCannotBeOrderedException;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class OrderTest extends TestCase
{
    private Customer $customer;

    private Category $category;

    protected function setUp(): void
    {
        $this->customer = new Customer(CustomerId::generate(), 'Ada Lovelace', Email::fromString('ada@example.com'));
        $this->category = new Category(CategoryId::generate(), 'Clothing');
    }

    #[Test]
    public function a_new_order_is_an_empty_draft(): void
    {
        $id = OrderId::generate();
        $before = new DateTimeImmutable();

        $order = new Order($id, $this->customer, 'EUR');

        self::assertSame($id->value, $order->id()->value);
        self::assertSame($this->customer, $order->customer());
        self::assertSame('EUR', $order->currency());
        self::assertSame(OrderStatus::Draft, $order->status());
        self::assertSame([], $order->lines());
        self::assertEquals(new Money(0, 'EUR'), $order->total());
        self::assertGreaterThanOrEqual($before, $order->createdAt());
        self::assertSame('UTC', $order->createdAt()->getTimezone()->getName());
    }

    #[Test]
    public function it_rejects_an_invalid_currency(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Order(OrderId::generate(), $this->customer, 'euro');
    }

    #[Test]
    public function a_line_keeps_the_price_the_product_had_when_it_was_added(): void
    {
        $order = $this->order();
        $tshirt = $this->product('TSH-BLK-M', 1999);

        $line = $order->addLine($tshirt, 2);
        $tshirt->changePrice(new Money(2499, 'EUR'));

        self::assertSame([$line], $order->lines());
        self::assertSame($order, $line->order());
        self::assertSame($tshirt, $line->product());
        self::assertSame(2, $line->quantity());
        self::assertEquals(new Money(1999, 'EUR'), $line->unitPrice());
        self::assertEquals(new Money(3998, 'EUR'), $line->total());
    }

    #[Test]
    public function adding_a_product_that_is_already_on_the_order_raises_its_quantity(): void
    {
        $order = $this->order();
        $tshirt = $this->product('TSH-BLK-M', 1999);

        $first = $order->addLine($tshirt, 2);
        $second = $order->addLine($tshirt, 3);

        self::assertSame($first, $second);
        self::assertCount(1, $order->lines());
        self::assertSame(5, $first->quantity());
    }

    #[Test]
    public function the_total_is_the_sum_of_the_lines_in_the_order_they_were_added(): void
    {
        $order = $this->order();
        $tshirt = $order->addLine($this->product('TSH-BLK-M', 1999), 2);
        $mug = $order->addLine($this->product('MUG-WHT', 850), 3);

        self::assertSame([$tshirt, $mug], $order->lines());
        self::assertEquals(new Money(2 * 1999 + 3 * 850, 'EUR'), $order->total());
    }

    #[Test]
    public function it_rejects_a_quantity_below_one(): void
    {
        $order = $this->order();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The quantity must be at least 1.');

        $order->addLine($this->product('TSH-BLK-M', 1999), 0);
    }

    #[Test]
    public function it_rejects_a_quantity_below_one_for_an_existing_line_and_keeps_it(): void
    {
        $order = $this->order();
        $tshirt = $this->product('TSH-BLK-M', 1999);
        $line = $order->addLine($tshirt, 2);

        try {
            $order->addLine($tshirt, -1);
            self::fail('Expected an InvalidArgumentException.');
        } catch (InvalidArgumentException) {
            self::assertSame(2, $line->quantity());
        }
    }

    #[Test]
    public function it_rejects_an_inactive_product(): void
    {
        $order = $this->order();
        $tshirt = $this->product('TSH-BLK-M', 1999);
        $tshirt->deactivate();

        $this->expectException(ProductCannotBeOrderedException::class);
        $this->expectExceptionMessage('Product "TSH-BLK-M" is not available.');

        $order->addLine($tshirt, 1);
    }

    #[Test]
    public function it_rejects_a_product_priced_in_another_currency(): void
    {
        $order = $this->order();
        $product = new Product(ProductId::generate(), Sku::fromString('TSH-BLK-M'), 'Black T-shirt', new Money(1999, 'USD'), $this->category);

        try {
            $order->addLine($product, 1);
            self::fail('Expected a ProductCannotBeOrderedException.');
        } catch (ProductCannotBeOrderedException $exception) {
            self::assertSame('Product "TSH-BLK-M" is priced in USD, but the order is in EUR.', $exception->getMessage());
            self::assertSame([], $order->lines());
        }
    }

    #[Test]
    public function an_order_goes_from_draft_to_placed_to_paid_to_shipped(): void
    {
        $order = $this->order();
        $order->addLine($this->product('TSH-BLK-M', 1999), 1);

        self::assertTrue($order->canMoveTo(OrderStatus::Placed));
        $order->place();
        self::assertSame(OrderStatus::Placed, $order->status());

        $order->pay();
        self::assertSame(OrderStatus::Paid, $order->status());

        $order->ship();
        self::assertSame(OrderStatus::Shipped, $order->status());
        self::assertFalse($order->canMoveTo(OrderStatus::Cancelled));
    }

    #[Test]
    public function an_order_can_be_placed_only_once(): void
    {
        $order = $this->order();
        $order->addLine($this->product('TSH-BLK-M', 1999), 1);
        $order->place();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage("This order can't be placed: it is placed.");

        $order->place();
    }

    #[Test]
    public function a_draft_cannot_be_paid(): void
    {
        $order = $this->order();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage("This order can't be paid: it is draft.");

        $order->pay();
    }

    #[Test]
    public function an_unpaid_order_cannot_be_shipped(): void
    {
        $order = $this->order();
        $order->addLine($this->product('TSH-BLK-M', 1999), 1);
        $order->place();

        try {
            $order->ship();
            self::fail('Expected a DomainException.');
        } catch (DomainException $exception) {
            self::assertSame("This order can't be shipped: it is placed.", $exception->getMessage());
            self::assertSame(OrderStatus::Placed, $order->status());
        }
    }

    #[Test]
    public function lines_can_only_be_added_to_a_draft(): void
    {
        $order = $this->order();
        $order->addLine($this->product('TSH-BLK-M', 1999), 1);
        $order->place();

        try {
            $order->addLine($this->product('MUG-WHT', 999), 1);
            self::fail('Expected a DomainException.');
        } catch (DomainException $exception) {
            self::assertSame('Lines can only be added to a draft order; this order is placed.', $exception->getMessage());
            self::assertCount(1, $order->lines());
        }
    }

    #[Test]
    public function cancelling_keeps_the_trimmed_reason(): void
    {
        $order = $this->order();
        $order->addLine($this->product('TSH-BLK-M', 1999), 1);
        $order->place();

        $order->cancel('  The customer changed their mind.  ');

        self::assertSame(OrderStatus::Cancelled, $order->status());
        self::assertSame('The customer changed their mind.', $order->cancelReason());
    }

    #[Test]
    public function a_draft_can_be_cancelled_without_a_reason(): void
    {
        $order = $this->order();

        $order->cancel();

        self::assertSame(OrderStatus::Cancelled, $order->status());
        self::assertNull($order->cancelReason());
    }

    #[Test]
    public function a_shipped_order_cannot_be_cancelled(): void
    {
        $order = $this->order();
        $order->addLine($this->product('TSH-BLK-M', 1999), 1);
        $order->place();
        $order->pay();
        $order->ship();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage("This order can't be cancelled: it is shipped.");

        $order->cancel();
    }

    #[Test]
    public function an_empty_or_too_long_reason_is_refused_and_the_order_stays_as_it_was(): void
    {
        $order = $this->order();

        foreach (['   ', str_repeat('x', 501)] as $reason) {
            try {
                $order->cancel($reason);
                self::fail('Expected an InvalidArgumentException.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('The cancel reason must be 1 to 500 characters.', $exception->getMessage());
                self::assertSame(OrderStatus::Draft, $order->status());
            }
        }
    }

    private function order(): Order
    {
        return new Order(OrderId::generate(), $this->customer, 'EUR');
    }

    private function product(string $sku, int $priceInCents): Product
    {
        return new Product(ProductId::generate(), Sku::fromString($sku), 'Product ' . $sku, new Money($priceInCents, 'EUR'), $this->category);
    }
}
