<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use Makamay\StockFlow\Domain\Order\Order;

/**
 * What CreateOrder returns: the order, and whether it was created by an
 * earlier request with the same Idempotency-Key (a replay) instead of now.
 */
final readonly class CreateOrderResult
{
    public function __construct(
        public Order $order,
        public bool $replayed,
    ) {}
}
