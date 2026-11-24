<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Redis;

use Makamay\StockFlow\Application\Health\HealthCheck;
use Predis\ClientInterface;
use Predis\PredisException;
use Psr\Log\LoggerInterface;

/**
 * Healthy when Redis answers PING.
 *
 * A failure is logged as a warning, not an error: without Redis the API
 * still works, only without the cache. The reason is never returned to
 * the client.
 */
final readonly class RedisHealthCheck implements HealthCheck
{
    public function __construct(
        private ClientInterface $redis,
        private LoggerInterface $logger,
    ) {}

    public function isHealthy(): bool
    {
        try {
            $this->redis->ping();

            return true;
        } catch (PredisException $exception) {
            $this->logger->warning('Redis health check failed.', ['exception' => $exception]);

            return false;
        }
    }
}
