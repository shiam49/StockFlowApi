<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Transaction;

/**
 * Runs work in one database transaction, so use cases can save several
 * things all-or-nothing without knowing which database library is used.
 */
interface TransactionManager
{
    /**
     * Commits when $operation returns; rolls back and rethrows when it throws.
     *
     * @template T
     *
     * @param callable(): T $operation
     *
     * @return T the value $operation returns
     */
    public function transactional(callable $operation): mixed;
}
