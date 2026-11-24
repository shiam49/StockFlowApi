<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Redis;

use Makamay\StockFlow\Application\Cache\CacheInterface;
use Predis\ClientInterface;
use Predis\PredisException;
use Psr\Log\LoggerInterface;

/**
 * Stores cache entries in Redis as JSON strings that expire after their TTL.
 *
 * When Redis cannot be reached or answers with an error, the failure is
 * logged as a warning and get() returns null, while set() and delete() do
 * nothing, so requests keep working from MySQL. A stored value that is not
 * a JSON array is treated as a miss too.
 */
final readonly class RedisCache implements CacheInterface
{
    public function __construct(
        private ClientInterface $redis,
        private LoggerInterface $logger,
    ) {}

    public function get(string $key): ?array
    {
        try {
            $json = $this->redis->get($key);
        } catch (PredisException $exception) {
            $this->logFailure('get', $key, $exception);

            return null;
        }

        if ($json === null) {
            return null;
        }

        $value = json_decode($json, true);

        if (!is_array($value)) {
            $this->logger->warning('Redis cache entry is not a JSON array; treating it as a miss.', ['key' => $key]);

            return null;
        }

        return $value;
    }

    public function set(string $key, array $value, int $ttlSeconds): void
    {
        // Outside the try: a value that can't be encoded is a bug in the
        // caller, not a cache outage, so it is not hidden.
        $json = json_encode($value, JSON_THROW_ON_ERROR);

        try {
            $this->redis->set($key, $json, 'EX', $ttlSeconds);
        } catch (PredisException $exception) {
            $this->logFailure('set', $key, $exception);
        }
    }

    public function delete(string $key): void
    {
        try {
            $this->redis->del($key);
        } catch (PredisException $exception) {
            $this->logFailure('delete', $key, $exception);
        }
    }

    private function logFailure(string $operation, string $key, PredisException $exception): void
    {
        $this->logger->warning(
            sprintf('Redis cache %s failed.', $operation),
            ['key' => $key, 'exception' => $exception],
        );
    }
}
