<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Makamay\StockFlow\Application\Category\CategoryNotFoundException;
use Makamay\StockFlow\Application\Category\CategoryRepositoryInterface;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;

/**
 * save() only hands the category to Doctrine; the TransactionManager
 * flushes and commits, so one use case writes everything in one transaction.
 */
final readonly class CategoryRepository implements CategoryRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function save(Category $category): void
    {
        $this->entityManager->persist($category);
    }

    public function get(CategoryId $id): Category
    {
        return $this->entityManager->find(Category::class, $id->value)
            ?? throw CategoryNotFoundException::withId($id);
    }

    public function existsWithName(string $name): bool
    {
        // The column's collation compares case-insensitively; Category trims names.
        return $this->entityManager->getRepository(Category::class)->count(['name' => trim($name)]) > 0;
    }
}
