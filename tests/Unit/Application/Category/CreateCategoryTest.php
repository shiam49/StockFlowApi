<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Category;

use Faker\Factory;
use Makamay\StockFlow\Application\Category\CategoryNameAlreadyExistsException;
use Makamay\StockFlow\Application\Category\CategoryRepositoryInterface;
use Makamay\StockFlow\Application\Category\CreateCategory;
use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The use case with an in-memory repository: no database needed.
 */
final class CreateCategoryTest extends TestCase
{
    #[Test]
    public function it_creates_and_saves_a_category(): void
    {
        $repository = new InMemoryCategoryRepository();
        $name = Factory::create()->company();

        $category = self::useCase($repository)->handle($name);

        self::assertSame($name, $category->name());
        self::assertSame([$category], $repository->saved);
    }

    #[Test]
    public function it_refuses_a_name_that_already_exists_and_saves_nothing(): void
    {
        $repository = new InMemoryCategoryRepository();
        $repository->save(new Category(CategoryId::generate(), 'Office supplies'));

        try {
            self::useCase($repository)->handle('office supplies');
            self::fail('Expected a CategoryNameAlreadyExistsException.');
        } catch (CategoryNameAlreadyExistsException) {
            self::assertCount(1, $repository->saved);
        }
    }

    private static function useCase(CategoryRepositoryInterface $repository): CreateCategory
    {
        // Runs the operation directly; transactions are tested with the real database.
        $transactions = new readonly class implements TransactionManager {
            public function transactional(callable $operation): mixed
            {
                return $operation();
            }
        };

        return new CreateCategory($repository, $transactions);
    }
}
