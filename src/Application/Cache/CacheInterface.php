<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Cache;

/**
 * A key-value cache for data that can be rebuilt from MySQL, which stays
 * the source of truth. Application code depends on this interface, not on
 * a cache library.
 *
 * Implementations must not throw when the cache is unavailable: get() then
 * returns null and set() and delete() do nothing, so callers fall back to
 * the database.
 */
interface CacheInterface
{
    /**
     * @return array<mixed>|null the stored value, or null on a miss
     *                           (never set, deleted, expired or cache unavailable)
     */
    public function get(string $key): ?array;

    /**
     * Stores the value under the key, replacing any previous value.
     *
     * @param array<mixed> $value
     * @param positive-int $ttlSeconds seconds until the entry expires
     */
    public function set(string $key, array $value, int $ttlSeconds): void;

    /**
     * Removes the key. Deleting a key that does not exist is not an error.
     */
    public function delete(string $key): void;
}
