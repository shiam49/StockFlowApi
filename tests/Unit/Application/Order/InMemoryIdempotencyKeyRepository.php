<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Order;

use Makamay\StockFlow\Application\Order\IdempotencyKey;
use Makamay\StockFlow\Application\Order\IdempotencyKeyRepositoryInterface;

/**
 * Keeps Idempotency-Keys in an array.
 */
final class InMemoryIdempotencyKeyRepository implements IdempotencyKeyRepositoryInterface
{
    /** @var array<string, IdempotencyKey> by key */
    public array $saved = [];

    public function save(IdempotencyKey $idempotencyKey): void
    {
        $this->saved[$idempotencyKey->key()] = $idempotencyKey;
    }

    public function find(string $key): ?IdempotencyKey
    {
        return $this->saved[$key] ?? null;
    }
}
