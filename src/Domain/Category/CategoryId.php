<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Category;

use Makamay\StockFlow\Domain\Shared\EntityId;

/**
 * Identifies a category.
 */
final readonly class CategoryId extends EntityId
{
    protected static function name(): string
    {
        return 'category';
    }
}
