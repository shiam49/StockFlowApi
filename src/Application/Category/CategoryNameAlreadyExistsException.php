<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Category;

use Makamay\StockFlow\Application\Exception\ConflictException;

final class CategoryNameAlreadyExistsException extends ConflictException
{
    public static function withName(string $name): self
    {
        return new self(sprintf('A category named "%s" already exists.', trim($name)));
    }
}
