<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\User;

use Makamay\StockFlow\Domain\Shared\EntityId;

/**
 * Identifies a user.
 */
final readonly class UserId extends EntityId
{
    protected static function name(): string
    {
        return 'user';
    }
}
