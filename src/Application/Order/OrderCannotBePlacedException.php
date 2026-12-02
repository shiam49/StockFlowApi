<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use Makamay\StockFlow\Application\Exception\ConflictException;
use Makamay\StockFlow\Domain\Order\Order;

final class OrderCannotBePlacedException extends ConflictException
{
    public static function notDraft(Order $order): self
    {
        return new self(sprintf(
            'Order "%s" is %s; only a draft order can be placed.',
            $order->id()->value,
            $order->status()->value,
        ));
    }
}
