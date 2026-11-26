<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;

/**
 * Stores and loads orders together with their lines
 */
interface OrderRepositoryInterface
{
    public function save(Order $order): void;

    /**
     * @throws OrderNotFoundException
     */
    public function get(OrderId $id): Order;
}
