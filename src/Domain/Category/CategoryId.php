<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Category;

use InvalidArgumentException;
use Symfony\Component\Uid\Uuid;

/**
 * Identifies a category. The ID is a UUID v7 created by the application,
 * so a category has its ID before it is saved. Version 7 UUIDs start with
 * a timestamp, so new IDs are added at the end of the primary key index.
 */
final readonly class CategoryId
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
            throw new InvalidArgumentException(sprintf('"%s" is not a valid category ID.', $value));
        }

        return new self(strtolower($value));
    }
}
