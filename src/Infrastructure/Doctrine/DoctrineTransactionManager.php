<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Doctrine;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Makamay\StockFlow\Application\Transaction\ConflictingWriteException;
use Makamay\StockFlow\Application\Transaction\TransactionManager;

/**
 * Uses Doctrine's wrapInTransaction(): it begins a transaction, runs the
 * operation, flushes the EntityManager and commits. If the operation
 * throws, it rolls back, closes the EntityManager and rethrows.
 *
 * A unique index violation means another request saved the same value
 * while this one ran (the use cases check for duplicates first); it becomes
 * a ConflictingWriteException, so use cases don't depend on Doctrine's
 * exceptions and the client gets 409 instead of 500.
 */
final readonly class DoctrineTransactionManager implements TransactionManager
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function transactional(callable $operation): mixed
    {
        try {
            return $this->entityManager->wrapInTransaction(static fn() => $operation());
        } catch (UniqueConstraintViolationException $exception) {
            throw ConflictingWriteException::because($exception);
        }
    }
}
