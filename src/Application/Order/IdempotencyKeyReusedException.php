<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use RuntimeException;

/**
 * The Idempotency-Key was already used for a different request. That is a
 * client bug: replaying the first order would hide it.
 */
final class IdempotencyKeyReusedException extends RuntimeException
{
    public static function withKey(string $key): self
    {
        return new self(sprintf('The Idempotency-Key "%s" was already used for a different order.', $key));
    }
}
