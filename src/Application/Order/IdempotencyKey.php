<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Makamay\StockFlow\Domain\Order\Order;

/**
 * Remembers which order a client's Idempotency-Key created, so a retried
 * POST /v1/orders returns that order instead of creating a second one.
 *
 * Not a business concept (it records an HTTP request), so it lives in the
 * Application layer; Doctrine stores it like an entity. The mapping lives in
 * src/Infrastructure/Doctrine/Mapping/Makamay.StockFlow.Application.Order.IdempotencyKey.dcm.xml.
 */
final class IdempotencyKey
{
    public const int MAX_LENGTH = 255;

    private readonly string $key;

    private readonly string $requestHash;

    private readonly Order $order;

    private readonly DateTimeImmutable $createdAt;

    /**
     * @param string $requestHash fingerprint of the request that created the order
     *
     * @throws InvalidArgumentException when the key is not valid (see validate())
     */
    public function __construct(string $key, string $requestHash, Order $order)
    {
        self::validate($key);

        $this->key = $key;
        $this->requestHash = $requestHash;
        $this->order = $order;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    /**
     * A key is 1 to 255 visible ASCII characters (no spaces), e.g. a UUID.
     *
     * @throws InvalidArgumentException
     */
    public static function validate(string $key): void
    {
        if (preg_match('/^[\x21-\x7E]{1,' . self::MAX_LENGTH . '}$/', $key) !== 1) {
            throw new InvalidArgumentException(sprintf(
                'The key must be 1 to %d visible ASCII characters without spaces.',
                self::MAX_LENGTH,
            ));
        }
    }

    /**
     * Whether a request with this fingerprint is the same request again.
     */
    public function matches(string $requestHash): bool
    {
        return hash_equals($this->requestHash, $requestHash);
    }

    public function key(): string
    {
        return $this->key;
    }

    public function order(): Order
    {
        return $this->order;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
