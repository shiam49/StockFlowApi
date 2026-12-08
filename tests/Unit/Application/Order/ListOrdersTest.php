<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Order;

use Makamay\StockFlow\Application\Order\ListOrders;
use Makamay\StockFlow\Application\Order\OrderFilter;
use Makamay\StockFlow\Application\User\ActingForOtherCustomerException;
use Makamay\StockFlow\Application\User\AuthenticatedUser;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\Order\OrderStatus;
use Makamay\StockFlow\Domain\User\UserId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ListOrdersTest extends TestCase
{
    private InMemoryOrderRepository $orders;

    private Customer $max;

    private Customer $grace;

    protected function setUp(): void
    {
        $this->orders = new InMemoryOrderRepository();
        $this->max = new Customer(CustomerId::generate(), 'Max Mustermann', Email::fromString('max@example.com'));
        $this->grace = new Customer(CustomerId::generate(), 'Grace Hopper', Email::fromString('grace@example.com'));
    }

    #[Test]
    public function a_customer_only_gets_their_own_orders(): void
    {
        $adasOrder = $this->saveOrder($this->max);
        $this->saveOrder($this->grace);

        $orders = $this->useCase()->handle($this->callerFor($this->max), new OrderFilter(), 20);

        self::assertSame([$adasOrder], $orders);
    }

    #[Test]
    public function a_customer_may_filter_by_their_own_id_and_status(): void
    {
        $this->saveOrder($this->max);

        $orders = $this->useCase()->handle(
            $this->callerFor($this->max),
            new OrderFilter($this->max->id(), OrderStatus::Placed),
            20,
        );

        self::assertSame([], $orders);
    }

    #[Test]
    public function a_customer_may_not_list_another_customers_orders(): void
    {
        $this->expectException(ActingForOtherCustomerException::class);

        $this->useCase()->handle($this->callerFor($this->max), new OrderFilter($this->grace->id()), 20);
    }

    #[Test]
    public function an_admin_gets_every_order_or_filters_by_customer(): void
    {
        $adasOrder = $this->saveOrder($this->max);
        $gracesOrder = $this->saveOrder($this->grace);
        $admin = AuthenticatedUser::admin(UserId::generate());

        self::assertSame([$gracesOrder, $adasOrder], $this->useCase()->handle($admin, new OrderFilter(), 20));
        self::assertSame([$gracesOrder], $this->useCase()->handle($admin, new OrderFilter($this->grace->id()), 20));
    }

    private function saveOrder(Customer $customer): Order
    {
        $order = new Order(OrderId::generate(), $customer, 'EUR');
        $this->orders->save($order);

        return $order;
    }

    private function callerFor(Customer $customer): AuthenticatedUser
    {
        return AuthenticatedUser::customer(UserId::generate(), $customer->id());
    }

    private function useCase(): ListOrders
    {
        return new ListOrders($this->orders);
    }
}
