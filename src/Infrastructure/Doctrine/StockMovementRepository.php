<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Makamay\StockFlow\Application\Inventory\StockMovementRepositoryInterface;
use Makamay\StockFlow\Domain\Inventory\StockMovement;

final readonly class StockMovementRepository implements StockMovementRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function save(StockMovement $movement): void
    {
        $this->entityManager->persist($movement);
    }
}
