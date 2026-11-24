<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application;

use Makamay\StockFlow\Application\Cache\CacheInterface;

/**
 * Keeps cache entries in an array, for unit tests. Values are stored as
 * JSON, like a real cache server stores them, so a value that would not
 * survive the round trip there does not survive it here either.
 *
 * Entries never expire; ttlOf() shows which TTL a key was stored with.
 */
final class InMemoryCache implements CacheInterface
{
    /** @var array<string, string> JSON per key */
    private array $values = [];

    /** @var array<string, positive-int> */
    private array $ttls = [];

    public function get(string $key): ?array
    {
        if (!array_key_exists($key, $this->values)) {
            return null;
        }

        $value = json_decode($this->values[$key], true, flags: JSON_THROW_ON_ERROR);

        return is_array($value) ? $value : null;
    }

    public function set(string $key, array $value, int $ttlSeconds): void
    {
        $this->values[$key] = json_encode($value, JSON_THROW_ON_ERROR);
        $this->ttls[$key] = $ttlSeconds;
    }

    public function delete(string $key): void
    {
        unset($this->values[$key], $this->ttls[$key]);
    }

    /**
     * @return positive-int|null the TTL the key was last stored with, or null if it is not stored
     */
    public function ttlOf(string $key): ?int
    {
        return $this->ttls[$key] ?? null;
    }
}
