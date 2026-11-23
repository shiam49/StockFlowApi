<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Category;

use Makamay\StockFlow\Application\Exception\NotFoundException;
use Makamay\StockFlow\Domain\Category\CategoryId;

final class CategoryNotFoundException extends NotFoundException
{
    public static function withId(CategoryId $id): self
    {
        return new self(sprintf('Category "%s" was not found.', $id->value));
    }
}
