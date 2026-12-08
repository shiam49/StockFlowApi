<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Order;

use InvalidArgumentException;
use Makamay\StockFlow\Application\Customer\CustomerNotFoundException;
use Makamay\StockFlow\Application\Order\CreateOrder;
use Makamay\StockFlow\Application\Order\IdempotencyKeyReusedException;
use Makamay\StockFlow\Application\Order\InvalidOrderLinesException;
use Makamay\StockFlow\Application\Order\OrderLineInput;
use Makamay\StockFlow\Application\User\ActingForOtherCustomerException;
use Makamay\StockFlow\Application\User\AuthenticatedUser;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\Order\OrderLine;
use Makamay\StockFlow\Domain\Order\OrderStatus;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Domain\User\UserId;
use Makamay\StockFlow\Tests\Unit\Application\Customer\InMemoryCustomerRepository;
use Makamay\StockFlow\Tests\Unit\Application\InMemoryTransactionManager;
use Makamay\StockFlow\Tests\Unit\Application\Product\InMemoryProductRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The use case with in-memory repositories: no database needed.
 */
final class CreateOrderTest extends TestCase
{
    private InMemoryCustomerRepository $customers;

    private InMemoryProductRepository $products;

    private InMemoryOrderRepository $orders;

    private InMemoryIdempotencyKeyRepository $idempotencyKeys;

    private Customer $customer;

    private Category $category;

    protected function setUp(): void
    {
        $this->customers = new InMemoryCustomerRepository();
        $this->products = new InMemoryProductRepository();
        $this->orders = new InMemoryOrderRepository();
        $this->idempotencyKeys = new InMemoryIdempotencyKeyRepository();

        $this->customer = new Customer(CustomerId::generate(), 'Ada Lovelace', Email::fromString('ada@example.com'));
        $this->customers->save($this->customer);
        $this->category = new Category(CategoryId::generate(), 'Clothing');
    }

    #[Test]
    public function it_creates_and_saves_a_draft_order_in_the_currency_of_its_products(): void
    {
        $tshirt = $this->product('TSH-BLK-M', 1999);
        $mug = $this->product('MUG-WHT', 850);

        $result = $this->useCase()->handle(self::admin(), $this->customer->id(), [
            new OrderLineInput($tshirt->id(), 2),
            new OrderLineInput($mug->id(), 1),
        ]);
        $order = $result->order;

        self::assertSame($this->customer, $order->customer());
        self::assertSame(OrderStatus::Draft, $order->status());
        self::assertSame('EUR', $order->currency());
        self::assertSame(
            [['TSH-BLK-M', 2], ['MUG-WHT', 1]],
            array_map(static fn(OrderLine $line): array => [$line->product()->sku()->value, $line->quantity()], $order->lines()),
        );
        self::assertEquals(new Money(2 * 1999 + 850, 'EUR'), $order->total());
        self::assertSame([$order], $this->orders->saved);
        self::assertFalse($result->replayed);
        self::assertSame([], $this->idempotencyKeys->saved);
    }

    #[Test]
    public function the_same_product_twice_becomes_one_line(): void
    {
        $tshirt = $this->product('TSH-BLK-M', 1999);

        $order = $this->useCase()->handle(self::admin(), $this->customer->id(), [
            new OrderLineInput($tshirt->id(), 2),
            new OrderLineInput($tshirt->id(), 3),
        ])->order;

        self::assertCount(1, $order->lines());
        self::assertSame(5, $order->lines()[0]->quantity());
    }

    #[Test]
    public function it_refuses_an_unknown_customer_and_saves_nothing(): void
    {
        $tshirt = $this->product('TSH-BLK-M', 1999);

        try {
            $this->useCase()->handle(self::admin(), CustomerId::generate(), [new OrderLineInput($tshirt->id(), 1)]);
            self::fail('Expected a CustomerNotFoundException.');
        } catch (CustomerNotFoundException) {
            self::assertSame([], $this->orders->saved);
        }
    }

    #[Test]
    public function it_reports_every_line_that_cannot_be_ordered_by_its_position_and_saves_nothing(): void
    {
        $tshirt = $this->product('TSH-BLK-M', 1999);
        $inactive = $this->product('CAP-RED', 1200);
        $inactive->deactivate();
        $inDollars = new Product(ProductId::generate(), Sku::fromString('MUG-USD'), 'Mug', new Money(900, 'USD'), $this->category);
        $this->products->save($inDollars);

        try {
            $this->useCase()->handle(self::admin(), $this->customer->id(), [
                new OrderLineInput($tshirt->id(), 1),
                new OrderLineInput(ProductId::generate(), 1),
                new OrderLineInput($inactive->id(), 1),
                new OrderLineInput($inDollars->id(), 1),
            ]);
            self::fail('Expected an InvalidOrderLinesException.');
        } catch (InvalidOrderLinesException $exception) {
            self::assertSame([
                1 => 'This product does not exist.',
                2 => 'Product "CAP-RED" is not available.',
                3 => 'Product "MUG-USD" is priced in USD, but the order is in EUR.',
            ], $exception->problems());
            self::assertSame([], $this->orders->saved);
        }
    }

    #[Test]
    public function it_reports_an_order_whose_products_all_do_not_exist(): void
    {
        try {
            $this->useCase()->handle(self::admin(), $this->customer->id(), [new OrderLineInput(ProductId::generate(), 1)]);
            self::fail('Expected an InvalidOrderLinesException.');
        } catch (InvalidOrderLinesException $exception) {
            self::assertSame([0 => 'This product does not exist.'], $exception->problems());
        }
    }

    #[Test]
    public function it_refuses_an_order_without_lines(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('An order needs at least one line.');

        $this->useCase()->handle(self::admin(), $this->customer->id(), []);
    }

    #[Test]
    public function it_saves_the_idempotency_key_with_the_new_order(): void
    {
        $tshirt = $this->product('TSH-BLK-M', 1999);

        $result = $this->useCase()->handle(self::admin(), $this->customer->id(), [new OrderLineInput($tshirt->id(), 1)], 'key-1');

        self::assertFalse($result->replayed);
        self::assertSame($result->order, $this->idempotencyKeys->find('key-1')?->order());
    }

    #[Test]
    public function the_same_key_and_request_again_returns_the_first_order_without_creating_another(): void
    {
        $tshirt = $this->product('TSH-BLK-M', 1999);
        $lines = [new OrderLineInput($tshirt->id(), 2)];
        $first = $this->useCase()->handle(self::admin(), $this->customer->id(), $lines, 'key-1');

        $again = $this->useCase()->handle(self::admin(), $this->customer->id(), [new OrderLineInput($tshirt->id(), 2)], 'key-1');

        self::assertTrue($again->replayed);
        self::assertSame($first->order, $again->order);
        self::assertCount(1, $this->orders->saved);
    }

    #[Test]
    public function the_same_key_with_a_different_request_is_refused_and_creates_nothing(): void
    {
        $tshirt = $this->product('TSH-BLK-M', 1999);
        $this->useCase()->handle(self::admin(), $this->customer->id(), [new OrderLineInput($tshirt->id(), 2)], 'key-1');

        try {
            $this->useCase()->handle(self::admin(), $this->customer->id(), [new OrderLineInput($tshirt->id(), 3)], 'key-1');
            self::fail('Expected an IdempotencyKeyReusedException.');
        } catch (IdempotencyKeyReusedException $exception) {
            self::assertSame('The Idempotency-Key "key-1" was already used for a different order.', $exception->getMessage());
            self::assertCount(1, $this->orders->saved);
        }
    }

    #[Test]
    public function different_keys_create_different_orders(): void
    {
        $tshirt = $this->product('TSH-BLK-M', 1999);
        $lines = [new OrderLineInput($tshirt->id(), 1)];

        $first = $this->useCase()->handle(self::admin(), $this->customer->id(), $lines, 'key-1');
        $second = $this->useCase()->handle(self::admin(), $this->customer->id(), $lines, 'key-2');

        self::assertNotSame($first->order, $second->order);
        self::assertCount(2, $this->orders->saved);
    }

    #[Test]
    public function a_failed_request_does_not_use_up_its_key(): void
    {
        try {
            $this->useCase()->handle(self::admin(), $this->customer->id(), [new OrderLineInput(ProductId::generate(), 1)], 'key-1');
            self::fail('Expected an InvalidOrderLinesException.');
        } catch (InvalidOrderLinesException) {
            self::assertSame([], $this->idempotencyKeys->saved);
        }
    }

    #[Test]
    public function a_customer_may_order_for_themselves(): void
    {
        $tshirt = $this->product('TSH-BLK-M', 1999);
        $caller = AuthenticatedUser::customer(UserId::generate(), $this->customer->id());

        $result = $this->useCase()->handle($caller, $this->customer->id(), [new OrderLineInput($tshirt->id(), 1)]);

        self::assertSame($this->customer, $result->order->customer());
    }

    #[Test]
    public function a_customer_may_not_order_for_another_customer(): void
    {
        $tshirt = $this->product('TSH-BLK-M', 1999);
        $caller = AuthenticatedUser::customer(UserId::generate(), CustomerId::generate());

        try {
            $this->useCase()->handle($caller, $this->customer->id(), [new OrderLineInput($tshirt->id(), 1)]);
            self::fail('Expected an ActingForOtherCustomerException.');
        } catch (ActingForOtherCustomerException $exception) {
            self::assertSame('Customers may only use their own customer ID.', $exception->getMessage());
        }

        self::assertSame([], $this->orders->saved);
    }

    private static function admin(): AuthenticatedUser
    {
        return AuthenticatedUser::admin(UserId::generate());
    }

    private function product(string $sku, int $priceInCents): Product
    {
        $product = new Product(ProductId::generate(), Sku::fromString($sku), 'Product ' . $sku, new Money($priceInCents, 'EUR'), $this->category);
        $this->products->save($product);

        return $product;
    }

    private function useCase(): CreateOrder
    {
        return new CreateOrder($this->customers, $this->products, $this->orders, $this->idempotencyKeys, new InMemoryTransactionManager());
    }
}
