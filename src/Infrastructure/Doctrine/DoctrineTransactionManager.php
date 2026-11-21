<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Makamay\StockFlow\Application\Transaction\TransactionManager;

/**
 * Uses Doctrine's wrapInTransaction(): it begins a transaction, runs the
 * operation, flushes the EntityManager and commits. If the operation
 * throws, it rolls back, closes the EntityManager and rethrows.
 */
final readonly class DoctrineTransactionManager implements TransactionManager
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function transactional(callable $operation): mixed
    {
        return $this->entityManager->wrapInTransaction(static fn() => $operation());
    }
}
