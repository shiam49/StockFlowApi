<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\RateLimit;

/**
 * Counts requests per key in a fixed time window, e.g. logins per client IP
 * per minute.
 */
interface RateLimiterInterface
{
    /**
     * Records a request and checks whether the key is still within its limit.
     * The first request starts the time window.
     */
    public function hit(string $key, int $limit, int $windowSeconds): RateLimitDecision;
}
