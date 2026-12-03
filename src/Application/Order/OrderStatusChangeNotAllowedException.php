<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use Makamay\StockFlow\Application\Exception\ConflictException;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderStatus;

final class OrderStatusChangeNotAllowedException extends ConflictException
{
    public static function for(Order $order, OrderStatus $next): self
    {
        return new self(sprintf(
            'Order "%s" can\'t be %s: it is %s.',
            $order->id()->value,
            $next->value,
            $order->status()->value,
        ));
    }
}
