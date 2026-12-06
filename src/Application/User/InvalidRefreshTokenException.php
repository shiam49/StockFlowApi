<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

use Makamay\StockFlow\Application\Exception\AuthenticationException;

/**
 * The same message for an unknown, expired, used or revoked refresh token:
 */
final class InvalidRefreshTokenException extends AuthenticationException
{
    public static function create(): self
    {
        return new self('The refresh token is invalid or has expired. Please log in again.');
    }
}
