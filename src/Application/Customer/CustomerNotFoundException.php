<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Customer;

use Makamay\StockFlow\Application\Exception\NotFoundException;
use Makamay\StockFlow\Domain\Customer\CustomerId;

final class CustomerNotFoundException extends NotFoundException
{
    public static function withId(CustomerId $id): self
    {
        return new self(sprintf('Customer "%s" was not found.', $id->value));
    }
}
