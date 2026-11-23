<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Category;

use Makamay\StockFlow\Application\Category\CategoryNotFoundException;
use Makamay\StockFlow\Application\Category\CategoryRepositoryInterface;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;

/**
 * Keeps categories in an array, for unit tests of use cases. Compares
 * names like MySQL's collation does: ignoring letter case.
 */
final class InMemoryCategoryRepository implements CategoryRepositoryInterface
{
    /** @var list<Category> */
    public array $saved = [];

    public function save(Category $category): void
    {
        $this->saved[] = $category;
    }

    public function get(CategoryId $id): Category
    {
        foreach ($this->saved as $category) {
            if ($category->id()->value === $id->value) {
                return $category;
            }
        }

        throw CategoryNotFoundException::withId($id);
    }

    public function existsWithName(string $name): bool
    {
        foreach ($this->saved as $category) {
            if (mb_strtolower($category->name()) === mb_strtolower(trim($name))) {
                return true;
            }
        }

        return false;
    }
}
