<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Domain\Inventory;

use InvalidArgumentException;
use Makamay\StockFlow\Domain\Inventory\StockMovementReason;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class StockMovementReasonTest extends TestCase
{
    #[Test]
    #[DataProvider('reasons')]
    public function from_string_accepts_each_reason(string $value, StockMovementReason $expected): void
    {
        self::assertSame($expected, StockMovementReason::fromString($value));
    }

    /**
     * @return iterable<string, array{string, StockMovementReason}>
     */
    public static function reasons(): iterable
    {
        yield 'received' => ['received', StockMovementReason::Received];
        yield 'correction' => ['correction', StockMovementReason::Correction];
        yield 'damaged' => ['damaged', StockMovementReason::Damaged];
    }

    #[Test]
    public function from_string_rejects_anything_else_and_lists_the_reasons(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"Received" is not a valid reason. Use one of: received, correction, damaged.');

        StockMovementReason::fromString('Received');
    }

    #[Test]
    public function shipped_is_not_a_manual_reason(): void
    {
        self::assertSame(
            [StockMovementReason::Received, StockMovementReason::Correction, StockMovementReason::Damaged],
            StockMovementReason::manual(),
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"shipped" is not a valid reason. Use one of: received, correction, damaged.');

        StockMovementReason::fromString('shipped');
    }
}
