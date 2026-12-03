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

    // Units left with a shipped order. Recorded only by shipping an order.
    case Shipped = 'shipped';

    /**
     * Reads a reason for a manual stock adjustment. "shipped" is not one:
     * only shipping an order records it.
     *
     * @throws InvalidArgumentException when $value is not one of the manual reasons
     */
    public static function fromString(string $value): self
    {
        $reason = self::tryFrom($value);

        if ($reason === null || $reason === self::Shipped) {
            throw new InvalidArgumentException(sprintf(
                '"%s" is not a valid reason. Use one of: %s.',
                $value,
                implode(', ', array_map(static fn(self $manual): string => $manual->value, self::manual())),
            ));
        }

        return $reason;
    }

    /**
     * The reasons a client may use for a manual adjustment.
     *
     * @return list<self>
     */
    public static function manual(): array
    {
        return [self::Received, self::Correction, self::Damaged];
    }
}
