<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Order;

/**
 * Where an order is in its life. Stored as its string value.
 * New orders are drafts; Order::place() moves a draft to placed. The other
 * statuses are not used yet.
 */
enum OrderStatus: string
{
    // Being put together: lines can be added.
    case Draft = 'draft';

    // Submitted by the customer; its stock is reserved.
    case Placed = 'placed';

    case Paid = 'paid';

    case Shipped = 'shipped';

    case Cancelled = 'cancelled';
}
