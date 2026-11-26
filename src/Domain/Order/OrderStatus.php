<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Order;

/**
 * Where an order is in its life. Stored as its string value.
 * New orders are drafts; nothing moves an order to another status yet.
 */
enum OrderStatus: string
{
    // Being put together: lines can be added.
    case Draft = 'draft';

    // Submitted by the customer.
    case Placed = 'placed';

    case Paid = 'paid';

    case Shipped = 'shipped';

    case Cancelled = 'cancelled';
}
