<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Customer;

use Makamay\StockFlow\Domain\Shared\EntityId;

/**
 * Identifies a customer.
 */
final readonly class CustomerId extends EntityId
{
    protected static function name(): string
    {
        return 'customer';
    }
}
