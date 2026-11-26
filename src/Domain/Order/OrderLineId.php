<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Order;

use InvalidArgumentException;
use Symfony\Component\Uid\Uuid;

/**
 * Identifies an order line. The ID is a UUID v7 created by the application,
 * so an order line has its ID before it is saved. Version 7 UUIDs start with
 * a timestamp, so they sort in creation order.
 */
final readonly class OrderLineId
{
    private function __construct(
        public string $value,
    ) {}

    public static function generate(): self
    {
        return new self(Uuid::v7()->toRfc4122());
    }

    /**
     * @throws InvalidArgumentException when $value is not a UUID
     */
    public static function fromString(string $value): self
    {
        if (!Uuid::isValid($value)) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid order line ID.', $value));
        }

        return new self(strtolower($value));
    }
}
