<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Order;

use Makamay\StockFlow\Application\Order\GetOrder;
use Makamay\StockFlow\Application\Order\OrderNotFoundException;
use Makamay\StockFlow\Application\User\AuthenticatedUser;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\User\UserId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class GetOrderTest extends TestCase
{
    private InMemoryOrderRepository $orders;

    private Order $order;

    protected function setUp(): void
    {
        $this->orders = new InMemoryOrderRepository();
        $customer = new Customer(CustomerId::generate(), 'Max Mustermann', Email::fromString('max@example.com'));
        $this->order = new Order(OrderId::generate(), $customer, 'EUR');
        $this->orders->save($this->order);
    }

    #[Test]
    public function the_customer_who_owns_the_order_gets_it(): void
    {
        $owner = AuthenticatedUser::customer(UserId::generate(), $this->order->customer()->id());

        self::assertSame($this->order, (new GetOrder($this->orders))->handle($owner, $this->order->id()));
    }

    #[Test]
    public function an_admin_gets_every_order(): void
    {
        $admin = AuthenticatedUser::admin(UserId::generate());

        self::assertSame($this->order, (new GetOrder($this->orders))->handle($admin, $this->order->id()));
    }

    #[Test]
    public function another_customer_gets_not_found(): void
    {
        $otherCustomer = AuthenticatedUser::customer(UserId::generate(), CustomerId::generate());

        $this->expectException(OrderNotFoundException::class);
        $this->expectExceptionMessage(sprintf('Order "%s" was not found.', $this->order->id()->value));

        (new GetOrder($this->orders))->handle($otherCustomer, $this->order->id());
    }
}
