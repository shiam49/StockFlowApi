<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Customer;

use Makamay\StockFlow\Application\Exception\ConflictException;
use Makamay\StockFlow\Domain\Customer\Email;

final class CustomerEmailAlreadyExistsException extends ConflictException
{
    public static function withEmail(Email $email): self
    {
        return new self(sprintf('A customer with email "%s" already exists.', $email->value));
    }
}
