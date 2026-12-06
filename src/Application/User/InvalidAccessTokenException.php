<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

use Makamay\StockFlow\Application\Exception\AuthenticationException;

/**
 * The same message for a missing, malformed, forged or expired access
 * token. The client must get a new one (refresh or log in) in every case.
 */
final class InvalidAccessTokenException extends AuthenticationException
{
    public static function create(): self
    {
        return new self('The access token is missing, invalid or has expired.');
    }
}
