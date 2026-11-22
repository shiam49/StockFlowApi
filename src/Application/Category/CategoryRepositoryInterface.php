<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Category;

use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;

/**
 * Stores and loads categories. Use cases depend on this interface;
 */
interface CategoryRepositoryInterface
{
    public function save(Category $category): void;

    /**
     * @throws CategoryNotFoundException
     */
    public function get(CategoryId $id): Category;


    public function existsWithName(string $name): bool;
}
