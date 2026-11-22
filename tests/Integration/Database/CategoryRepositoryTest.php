<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Database;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Faker\Factory;
use Makamay\StockFlow\Application\Category\CategoryNotFoundException;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Infrastructure\Doctrine\CategoryRepository;
use PHPUnit\Framework\Attributes\Test;

final class CategoryRepositoryTest extends DatabaseTestCase
{
    private CategoryRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new CategoryRepository($this->entityManager);
    }

    #[Test]
    public function a_saved_category_can_be_loaded_by_its_id(): void
    {
        $category = new Category(CategoryId::generate(), Factory::create()->company());

        $this->repository->save($category);
        $this->flushAndForget();

        $loaded = $this->repository->get($category->id());

        self::assertNotSame($category, $loaded);
        self::assertSame($category->id()->value, $loaded->id()->value);
        self::assertSame($category->name(), $loaded->name());
    }

    #[Test]
    public function get_throws_when_the_category_does_not_exist(): void
    {
        $this->expectException(CategoryNotFoundException::class);

        $this->repository->get(CategoryId::generate());
    }

    #[Test]
    public function exists_with_name_ignores_letter_case_and_surrounding_spaces(): void
    {
        $this->repository->save(new Category(CategoryId::generate(), 'Office supplies'));
        $this->flushAndForget();

        self::assertTrue($this->repository->existsWithName('Office supplies'));
        self::assertTrue($this->repository->existsWithName(' OFFICE SUPPLIES '));
        self::assertFalse($this->repository->existsWithName('Garden tools'));
    }

    #[Test]
    public function the_database_rejects_a_second_category_with_the_same_name(): void
    {
        $name = Factory::create()->company();
        $this->repository->save(new Category(CategoryId::generate(), $name));
        $this->repository->save(new Category(CategoryId::generate(), mb_strtoupper($name)));

        $this->expectException(UniqueConstraintViolationException::class);

        $this->entityManager->flush();
    }

    /**
     * Writes pending changes and empties Doctrine's identity map,
     * so the next read comes from the database.
     */
    private function flushAndForget(): void
    {
        $this->entityManager->flush();
        $this->entityManager->clear();
    }
}
