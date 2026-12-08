<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\RateLimit;

use Makamay\StockFlow\Application\RateLimit\RateLimitDecision;
use Makamay\StockFlow\Application\RateLimit\RateLimiterInterface;

/**
 * Counts hits per key in memory; a refused hit waits the whole window.
 */
final class InMemoryRateLimiter implements RateLimiterInterface
{
    /** @var array<string, int> hits per key */
    public array $hits = [];

    public function hit(string $key, int $limit, int $windowSeconds): RateLimitDecision
    {
        $this->hits[$key] = ($this->hits[$key] ?? 0) + 1;

        return $this->hits[$key] <= $limit ? RateLimitDecision::allow() : RateLimitDecision::refuse($windowSeconds);
    }
}
