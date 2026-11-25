<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Customer;

use InvalidArgumentException;
use Symfony\Component\Uid\Uuid;

final readonly class CustomerId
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
            throw new InvalidArgumentException(sprintf('"%s" is not a valid customer ID.', $value));
        }

        return new self(strtolower($value));
    }
}
