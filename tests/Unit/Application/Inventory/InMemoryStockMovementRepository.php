<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Inventory;

use Makamay\StockFlow\Application\Inventory\StockMovementRepositoryInterface;
use Makamay\StockFlow\Domain\Inventory\StockMovement;

final class InMemoryStockMovementRepository implements StockMovementRepositoryInterface
{
    /** @var list<StockMovement> */
    public array $saved = [];

    public function save(StockMovement $movement): void
    {
        $this->saved[] = $movement;
    }
}
