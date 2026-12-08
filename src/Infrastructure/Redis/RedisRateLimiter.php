<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Redis;

use Makamay\StockFlow\Application\RateLimit\RateLimitDecision;
use Makamay\StockFlow\Application\RateLimit\RateLimiterInterface;
use Predis\ClientInterface;
use Predis\PredisException;
use Psr\Log\LoggerInterface;

/**
 * Fixed-window rate limiting in Redis: one counter per key, e.g.
 * "stockflow:rate_limit:login:203.0.113.7", that expires when the window ends.
 *
 * If Redis cannot be reached, the request is allowed and a warning is
 * logged: an outage must not lock everyone out of logging in.
 */
final readonly class RedisRateLimiter implements RateLimiterInterface
{
    public function __construct(
        private ClientInterface $redis,
        private LoggerInterface $logger,
    ) {}

    public function hit(string $key, int $limit, int $windowSeconds): RateLimitDecision
    {
        $redisKey = 'rate_limit:' . $key;

        try {
            // INCR is atomic, so parallel requests are all counted.
            $count = $this->redis->incr($redisKey);

            // The first request starts the window.
            if ($count === 1) {
                $this->redis->expire($redisKey, $windowSeconds);
            }

            if ($count <= $limit) {
                return RateLimitDecision::allow();
            }

            $secondsLeft = $this->redis->ttl($redisKey);

            // -1: the key has no expiry (the EXPIRE above was lost, e.g. the
            // connection dropped). Set it now, or the key would block forever.
            if ($secondsLeft === -1) {
                $this->redis->expire($redisKey, $windowSeconds);
                $secondsLeft = $windowSeconds;
            }

            return RateLimitDecision::refuse(max(1, $secondsLeft));
        } catch (PredisException $exception) {
            $this->logger->warning('Rate limiter is unavailable; request allowed.', [
                'key' => $key,
                'exception' => $exception,
            ]);

            return RateLimitDecision::allow();
        }
    }
}
