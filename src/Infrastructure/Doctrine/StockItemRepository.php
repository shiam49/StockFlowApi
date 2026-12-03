<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Doctrine;

use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Makamay\StockFlow\Application\Inventory\StockItemNotFoundException;
use Makamay\StockFlow\Application\Inventory\StockItemRepositoryInterface;
use Makamay\StockFlow\Domain\Inventory\StockItem;
use Makamay\StockFlow\Domain\Product\ProductId;

/**
 * save() only hands the stock item to Doctrine; the TransactionManager
 * flushes and commits, so one use case writes everything in one transaction.
 */
final readonly class StockItemRepository implements StockItemRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function save(StockItem $stockItem): void
    {
        $this->entityManager->persist($stockItem);
    }

    public function get(ProductId $productId): StockItem
    {
        // The stock item's ID is its product's ID (derived identity).
        return $this->entityManager->find(StockItem::class, $productId->value)
            ?? throw StockItemNotFoundException::forProduct($productId);
    }

    public function getForUpdate(ProductId $productId): StockItem
    {
        // SELECT ... FOR UPDATE: MySQL locks the row until the transaction ends.
        return $this->entityManager->find(StockItem::class, $productId->value, LockMode::PESSIMISTIC_WRITE)
            ?? throw StockItemNotFoundException::forProduct($productId);
    }

    public function getManyForUpdate(array $productIds): array
    {
        usort($productIds, static fn(ProductId $a, ProductId $b): int => strcmp($a->value, $b->value));

        $stockItems = [];
        foreach ($productIds as $productId) {
            $stockItems[$productId->value] = $this->getForUpdate($productId);
        }

        return $stockItems;
    }
}
