<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Category;

use Makamay\StockFlow\Domain\Category\CategoryId;
use RuntimeException;

final class CategoryNotFoundException extends RuntimeException
{
    public static function withId(CategoryId $id): self
    {
        return new self(sprintf('Category "%s" was not found.', $id->value));
    }
}
