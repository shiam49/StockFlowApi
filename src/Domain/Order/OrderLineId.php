<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Order;

use Makamay\StockFlow\Domain\Shared\EntityId;

/**
 * Identifies an order line.
 */
final readonly class OrderLineId extends EntityId
{
    protected static function name(): string
    {
        return 'order line';
    }
}
