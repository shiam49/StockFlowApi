<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use Makamay\StockFlow\Application\Exception\NotFoundException;
use Makamay\StockFlow\Domain\Order\OrderId;

final class OrderNotFoundException extends NotFoundException
{
    public static function withId(OrderId $id): self
    {
        return new self(sprintf('Order "%s" was not found.', $id->value));
    }
}
