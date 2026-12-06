<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\User;

use Makamay\StockFlow\Domain\Shared\EntityId;

/**
 * Identifies a refresh token.
 */
final readonly class RefreshTokenId extends EntityId
{
    protected static function name(): string
    {
        return 'refresh token';
    }
}
