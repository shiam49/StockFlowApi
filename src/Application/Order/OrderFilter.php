<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Order\OrderStatus;

/**
 * Which orders to list. A null value means "don't filter on this".
 */
final readonly class OrderFilter
{
    public function __construct(
        public ?CustomerId $customerId = null,
        public ?OrderStatus $status = null,
    ) {}
}
