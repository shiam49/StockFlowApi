<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Product;

use InvalidArgumentException;

/**
 * A stock keeping unit, for example "TSH-BLK-M": 3 to 32 letters, digits
 * and hyphens, starting with a letter or digit. Stored in uppercase, so
 * "tsh-blk-m" and "TSH-BLK-M" are the same SKU.
 */
final readonly class Sku
{
    public const int MAX_LENGTH = 32;

    private const string PATTERN = '/^[A-Z0-9][A-Z0-9-]{2,31}$/';

    private function __construct(
        public string $value,
    ) {}

    /**
     * @throws InvalidArgumentException when $value does not have the SKU format
     */
    public static function fromString(string $value): self
    {
        $sku = strtoupper(trim($value));

        if (preg_match(self::PATTERN, $sku) !== 1) {
            throw new InvalidArgumentException(sprintf(
                '"%s" is not a valid SKU: use 3 to %d letters, digits and hyphens, starting with a letter or digit.',
                $value,
                self::MAX_LENGTH,
            ));
        }

        return new self($sku);
    }
}
