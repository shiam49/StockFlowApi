<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Domain\Order;

use Makamay\StockFlow\Domain\Order\OrderStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class OrderStatusTest extends TestCase
{
    /**
     * Every allowed move; all other pairs must be refused.
     */
    private const array ALLOWED = [
        'draft' => ['placed', 'cancelled'],
        'placed' => ['paid', 'cancelled'],
        'paid' => ['shipped', 'cancelled'],
        'shipped' => [],
        'cancelled' => [],
    ];

    #[Test]
    #[DataProvider('everyPair')]
    public function only_the_moves_in_the_table_are_allowed(OrderStatus $from, OrderStatus $to): void
    {
        self::assertSame(
            in_array($to->value, self::ALLOWED[$from->value], true),
            $from->canMoveTo($to),
        );
    }

    #[Test]
    public function only_placed_and_paid_orders_hold_reserved_stock(): void
    {
        self::assertSame(
            ['draft' => false, 'placed' => true, 'paid' => true, 'shipped' => false, 'cancelled' => false],
            array_combine(
                array_map(static fn(OrderStatus $status): string => $status->value, OrderStatus::cases()),
                array_map(static fn(OrderStatus $status): bool => $status->holdsReservedStock(), OrderStatus::cases()),
            ),
        );
    }

    /**
     * @return iterable<string, array{OrderStatus, OrderStatus}>
     */
    public static function everyPair(): iterable
    {
        foreach (OrderStatus::cases() as $from) {
            foreach (OrderStatus::cases() as $to) {
                yield $from->value . ' to ' . $to->value => [$from, $to];
            }
        }
    }
}
