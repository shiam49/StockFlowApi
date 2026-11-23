<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Category;

use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;

/**
 * Use case: create a category with a name no other category has.
 */
final readonly class CreateCategory
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
        private TransactionManager $transactions,
    ) {}

    /**
     * @throws CategoryNameAlreadyExistsException
     */
    public function handle(string $name): Category
    {
        return $this->transactions->transactional(function () use ($name): Category {
            // The unique index on categories.name is the final guard; this
            // check turns the usual case into a clear 409 instead of a 500.
            if ($this->categories->existsWithName($name)) {
                throw CategoryNameAlreadyExistsException::withName($name);
            }

            $category = new Category(CategoryId::generate(), $name);
            $this->categories->save($category);

            return $category;
        });
    }
}
