<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

use Makamay\StockFlow\Application\Exception\AuthenticationException;

/**
 * Uses the same error for unknown emails and wrong passwords
 * to prevent revealing registered email addresses.
 */
final class InvalidCredentialsException extends AuthenticationException
{
    public static function create(): self
    {
        return new self('The email or password is wrong.');
    }
}
