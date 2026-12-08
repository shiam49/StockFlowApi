<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

use Makamay\StockFlow\Application\Exception\AccessDeniedException;

final class ActingForOtherCustomerException extends AccessDeniedException
{
    public static function create(): self
    {
        return new self('Customers may only use their own customer ID.');
    }
}
