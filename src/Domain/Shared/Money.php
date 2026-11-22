<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Shared;

use InvalidArgumentException;

/**
 * An amount of money in minor units (cents) and an ISO 4217 currency code:
 * new Money(1999, 'EUR') is 19.99 EUR. Integers, never floats, so amounts
 * are exact.
 *
 * Mapped as a Doctrine embeddable
 * (src/Infrastructure/Doctrine/Mapping/Makamay.StockFlow.Domain.Shared.Money.dcm.xml),
 * so it is stored in the owning entity's table.
 */
final readonly class Money
{
    /**
     * @throws InvalidArgumentException when the amount is negative or the currency is not three capital letters
     */
    public function __construct(
        public int $amount,
        public string $currency,
    ) {
        if ($amount < 0) {
            throw new InvalidArgumentException('An amount of money must not be negative.');
        }

        if (preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
            throw new InvalidArgumentException(sprintf(
                '"%s" is not a currency code; use three capital letters, for example "EUR".',
                $currency,
            ));
        }
    }
}
