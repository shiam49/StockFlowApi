<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Database;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Faker\Factory;
use Makamay\StockFlow\Application\Order\OrderFilter;
use Makamay\StockFlow\Application\Order\OrderNotFoundException;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\Order\OrderLine;
use Makamay\StockFlow\Domain\Order\OrderLineId;
use Makamay\StockFlow\Domain\Order\OrderStatus;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Infrastructure\Doctrine\OrderRepository;
use PHPUnit\Framework\Attributes\Test;

final class OrderRepositoryTest extends DatabaseTestCase
{
    private OrderRepository $repository;

    private Customer $customer;

    private Product $tshirt;

    private Product $mug;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new OrderRepository($this->entityManager);

        // Orders need a saved customer, lines a saved product (foreign keys).
        $faker = Factory::create();
        $category = new Category(CategoryId::generate(), $faker->company());
        $this->customer = new Customer(CustomerId::generate(), $faker->name(), Email::fromString($faker->safeEmail()));
        $this->tshirt = new Product(ProductId::generate(), Sku::fromString('TSH-BLK-M'), 'Black T-shirt', new Money(1999, 'EUR'), $category);
        $this->mug = new Product(ProductId::generate(), Sku::fromString('MUG-WHT'), 'White mug', new Money(850, 'EUR'), $category);
        foreach ([$category, $this->customer, $this->tshirt, $this->mug] as $entity) {
            $this->entityManager->persist($entity);
        }
    }

    #[Test]
    public function a_saved_order_is_loaded_with_its_lines_in_the_order_they_were_added(): void
    {
        $order = new Order(OrderId::generate(), $this->customer, 'EUR');
        $order->addLine($this->tshirt, 2);
        $order->addLine($this->mug, 3);

        $this->repository->save($order);
        $this->flushAndForget();

        $loaded = $this->repository->get($order->id());

        self::assertNotSame($order, $loaded);
        self::assertSame($order->id()->value, $loaded->id()->value);
        self::assertSame($this->customer->id()->value, $loaded->customer()->id()->value);
        self::assertSame('EUR', $loaded->currency());
        self::assertSame(OrderStatus::Draft, $loaded->status());
        self::assertSame($order->createdAt()->format('Y-m-d H:i:s'), $loaded->createdAt()->format('Y-m-d H:i:s'));
        self::assertSame(
            [['TSH-BLK-M', 2, 1999], ['MUG-WHT', 3, 850]],
            array_map(
                static fn(OrderLine $line): array => [$line->product()->sku()->value, $line->quantity(), $line->unitPrice()->amount],
                $loaded->lines(),
            ),
        );
        self::assertEquals(new Money(2 * 1999 + 3 * 850, 'EUR'), $loaded->total());
    }

    #[Test]
    public function a_line_keeps_its_price_when_the_product_price_changes_later(): void
    {
        $order = new Order(OrderId::generate(), $this->customer, 'EUR');
        $order->addLine($this->tshirt, 1);
        $this->repository->save($order);
        $this->flushAndForget();

        $this->entityManager->getConnection()->executeStatement(
            'UPDATE products SET price_amount = 2499 WHERE id = ?',
            [$this->tshirt->id()->value],
        );

        $line = $this->repository->get($order->id())->lines()[0];
        self::assertSame(1999, $line->unitPrice()->amount);
        self::assertSame(2499, $line->product()->price()->amount);
    }

    #[Test]
    public function adding_more_of_a_saved_line_updates_its_quantity(): void
    {
        $order = new Order(OrderId::generate(), $this->customer, 'EUR');
        $order->addLine($this->tshirt, 1);
        $this->repository->save($order);
        $this->flushAndForget();

        $tshirt = $this->entityManager->find(Product::class, $this->tshirt->id()->value);
        self::assertInstanceOf(Product::class, $tshirt);
        $this->repository->get($order->id())->addLine($tshirt, 4);
        $this->flushAndForget();

        self::assertSame(
            [5],
            $this->entityManager->getConnection()->fetchFirstColumn(
                'SELECT quantity FROM order_lines WHERE order_id = ?',
                [$order->id()->value],
            ),
        );
    }

    #[Test]
    public function get_for_update_loads_the_order_so_it_can_be_changed_and_saved(): void
    {
        $order = new Order(OrderId::generate(), $this->customer, 'EUR');
        $order->addLine($this->tshirt, 1);
        $this->repository->save($order);
        $this->flushAndForget();

        $this->repository->getForUpdate($order->id())->place();
        $this->flushAndForget();

        self::assertSame(OrderStatus::Placed, $this->repository->get($order->id())->status());
    }

    #[Test]
    public function get_for_update_returns_an_order_that_is_already_loaded(): void
    {
        $order = new Order(OrderId::generate(), $this->customer, 'EUR');
        $order->addLine($this->tshirt, 1);
        $this->repository->save($order);
        $this->entityManager->flush();

        // Still in Doctrine's identity map, as in the HTTP tests where the
        // order is created and placed with the same EntityManager.
        self::assertSame($order, $this->repository->getForUpdate($order->id()));
    }

    #[Test]
    public function get_for_update_throws_when_the_order_does_not_exist(): void
    {
        $this->expectException(OrderNotFoundException::class);

        $this->repository->getForUpdate(OrderId::generate());
    }

    #[Test]
    public function the_cancel_reason_is_saved_and_loaded(): void
    {
        $order = new Order(OrderId::generate(), $this->customer, 'EUR');
        $order->cancel('The customer changed their mind.');
        $this->repository->save($order);
        $this->flushAndForget();

        $loaded = $this->repository->get($order->id());

        self::assertSame(OrderStatus::Cancelled, $loaded->status());
        self::assertSame('The customer changed their mind.', $loaded->cancelReason());
    }

    #[Test]
    public function search_returns_orders_newest_first_with_their_lines(): void
    {
        $older = $this->savedOrder([[$this->tshirt, 2], [$this->mug, 1]]);
        $newer = $this->savedOrder([[$this->mug, 3]]);
        $this->flushAndForget();

        $orders = $this->repository->search(new OrderFilter(), 10);

        self::assertSame([$newer->id()->value, $older->id()->value], self::ids($orders));
        self::assertSame(
            [[$this->tshirt->id()->value, 2], [$this->mug->id()->value, 1]],
            array_map(static fn(OrderLine $line): array => [$line->product()->id()->value, $line->quantity()], $orders[1]->lines()),
        );
        self::assertSame(2550, $orders[0]->total()->amount);
    }

    #[Test]
    public function search_filters_by_customer_and_status_and_continues_before_a_given_order(): void
    {
        $faker = Factory::create();
        $otherCustomer = new Customer(CustomerId::generate(), $faker->name(), Email::fromString('other-' . $faker->safeEmail()));
        $this->entityManager->persist($otherCustomer);

        $first = $this->savedOrder([[$this->tshirt, 1]]);
        $second = $this->savedOrder([[$this->tshirt, 1]], $otherCustomer);
        $third = $this->savedOrder([[$this->mug, 1]]);
        $third->place();
        $this->flushAndForget();

        self::assertSame([$third->id()->value, $first->id()->value], self::ids($this->repository->search(new OrderFilter($this->customer->id()), 10)));
        self::assertSame([$third->id()->value], self::ids($this->repository->search(new OrderFilter(status: OrderStatus::Placed), 10)));
        self::assertSame([$third->id()->value, $second->id()->value], self::ids($this->repository->search(new OrderFilter(), 2)));
        self::assertSame([$first->id()->value], self::ids($this->repository->search(new OrderFilter(), 2, $second->id())));
        self::assertSame([], $this->repository->search(new OrderFilter(status: OrderStatus::Shipped), 10));
    }

    #[Test]
    public function get_throws_when_the_order_does_not_exist(): void
    {
        $this->expectException(OrderNotFoundException::class);

        $this->repository->get(OrderId::generate());
    }

    #[Test]
    public function the_database_allows_only_one_line_per_product_on_an_order(): void
    {
        $order = new Order(OrderId::generate(), $this->customer, 'EUR');
        $order->addLine($this->tshirt, 1);
        $this->repository->save($order);
        $this->entityManager->flush();

        // Plain SQL: the Order class already merges lines for the same product.
        $this->expectException(UniqueConstraintViolationException::class);

        $this->entityManager->getConnection()->executeStatement(
            'INSERT INTO order_lines (id, order_id, product_id, quantity, unit_price_amount, unit_price_currency) VALUES (?, ?, ?, 1, 1999, ?)',
            [OrderLineId::generate()->value, $order->id()->value, $this->tshirt->id()->value, 'EUR'],
        );
    }

    /**
     * A draft order with these lines, saved but not flushed yet.
     *
     * @param list<array{Product, int}> $lines product and quantity
     */
    private function savedOrder(array $lines, ?Customer $customer = null): Order
    {
        $order = new Order(OrderId::generate(), $customer ?? $this->customer, 'EUR');
        foreach ($lines as [$product, $quantity]) {
            $order->addLine($product, $quantity);
        }
        $this->repository->save($order);

        return $order;
    }

    /**
     * @param list<Order> $orders
     *
     * @return list<string>
     */
    private static function ids(array $orders): array
    {
        return array_map(static fn(Order $order): string => $order->id()->value, $orders);
    }

    /**
     * Writes pending changes and empties Doctrine's identity map,
     * so the next read comes from the database.
     */
    private function flushAndForget(): void
    {
        $this->entityManager->flush();
        $this->entityManager->clear();
    }
}
