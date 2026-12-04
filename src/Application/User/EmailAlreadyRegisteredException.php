<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

use Makamay\StockFlow\Application\Exception\ConflictException;
use Makamay\StockFlow\Domain\Customer\Email;

final class EmailAlreadyRegisteredException extends ConflictException
{
    public static function withEmail(Email $email): self
    {
        return new self(sprintf('The email "%s" is already registered.', $email->value));
    }
}
