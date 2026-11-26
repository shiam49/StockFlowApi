<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Inventory;

use Makamay\StockFlow\Domain\Shared\EntityId;

/**
 * Identifies a stock movement.
 */
final readonly class StockMovementId extends EntityId
{
    protected static function name(): string
    {
        return 'stock movement';
    }
}
