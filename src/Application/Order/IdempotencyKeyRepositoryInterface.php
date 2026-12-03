<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

/**
 * Stores and loads the Idempotency-Keys of created orders. Use cases depend
 * on this interface; Infrastructure provides the implementation.
 */
interface IdempotencyKeyRepositoryInterface
{
    /**
     * Adds the key. It is written to the database, together with its order,
     * when the surrounding TransactionManager::transactional() call commits.
     */
    public function save(IdempotencyKey $idempotencyKey): void;

    /**
     * The saved key, or null when no committed request used it yet.
     */
    public function find(string $key): ?IdempotencyKey;
}
