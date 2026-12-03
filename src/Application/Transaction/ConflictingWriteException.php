<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Transaction;

use Makamay\StockFlow\Application\Exception\ConflictException;
use Throwable;

/**
 * Handles duplicate values caused by concurrent requests.
 * Returns 409 Conflict. Retrying gives the normal response.
 */
final class ConflictingWriteException extends ConflictException
{
    public static function because(Throwable $previous): self
    {
        return new self('Another request saved conflicting data at the same moment. Please retry.', 0, $previous);
    }
}
