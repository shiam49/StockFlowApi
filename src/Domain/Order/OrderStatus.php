<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Order;

/**
 * Where an order is in its life. Stored as its string value.
 *
 * canMoveTo() is the one place that says which status may follow which:
 *
 *   draft  → placed, cancelled
 *   placed → paid, cancelled
 *   paid   → shipped, cancelled
 *   shipped and cancelled are final.
 */
enum OrderStatus: string
{
    // Being put together: lines can be added.
    case Draft = 'draft';

    // Submitted by the customer; its stock is reserved.
    case Placed = 'placed';

    // The customer has paid.
    case Paid = 'paid';

    // The goods have left the warehouse.
    case Shipped = 'shipped';

    // Stopped before shipping.
    case Cancelled = 'cancelled';

    /**
     * Whether an order in this status holds reserved stock: from placing
     * until it is shipped or cancelled.
     */
    public function holdsReservedStock(): bool
    {
        return $this === self::Placed || $this === self::Paid;
    }

    public function canMoveTo(self $next): bool
    {
        $allowed = match ($this) {
            self::Draft => [self::Placed, self::Cancelled],
            self::Placed => [self::Paid, self::Cancelled],
            self::Paid => [self::Shipped, self::Cancelled],
            self::Shipped, self::Cancelled => [],
        };

        return in_array($next, $allowed, true);
    }
}
