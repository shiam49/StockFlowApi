<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Inventory;

use Makamay\StockFlow\Domain\Inventory\StockMovement;

/**
 * Stores the stock movement history.
 */
interface StockMovementRepositoryInterface
{
    public function save(StockMovement $movement): void;
}
