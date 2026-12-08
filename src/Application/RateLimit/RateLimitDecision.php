<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\RateLimit;

/**
 * The answer of a rate limiter: allowed, or refused with the number of
 * seconds until the window ends.
 */
final readonly class RateLimitDecision
{
    private function __construct(
        public bool $allowed,
        public int $retryAfterSeconds,
    ) {}

    public static function allow(): self
    {
        return new self(true, 0);
    }

    public static function refuse(int $retryAfterSeconds): self
    {
        return new self(false, $retryAfterSeconds);
    }
}
