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
