<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Inventory;

use InvalidArgumentException;

/**
 * Why the on-hand quantity of a product changed. Stored as its string value.
 */
enum StockMovementReason: string
{
    // Goods arrived at the warehouse.
    case Received = 'received';

    // The count was corrected, for example after a stocktake.
    case Correction = 'correction';

    // Units were broken or lost.
    case Damaged = 'damaged';

    /**
     * @throws InvalidArgumentException when $value is not one of the reasons
     */
    public static function fromString(string $value): self
    {
        return self::tryFrom($value) ?? throw new InvalidArgumentException(sprintf(
            '"%s" is not a valid reason. Use one of: %s.',
            $value,
            implode(', ', array_map(static fn(self $reason): string => $reason->value, self::cases())),
        ));
    }
}
