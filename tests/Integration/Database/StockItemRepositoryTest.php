<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Database;

use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Faker\Factory;
use Makamay\StockFlow\Application\Inventory\StockItemNotFoundException;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Inventory\StockItem;
use Makamay\StockFlow\Domain\Inventory\StockMovementReason;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Infrastructure\Doctrine\StockItemRepository;
use PHPUnit\Framework\Attributes\Test;

final class StockItemRepositoryTest extends DatabaseTestCase
{
    private StockItemRepository $repository;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new StockItemRepository($this->entityManager);

        // Every stock item needs a saved product (foreign key), and every
        // product a saved category.
        $faker = Factory::create();
        $category = new Category(CategoryId::generate(), $faker->company());
        $this->product = new Product(
            ProductId::generate(),
            Sku::fromString($faker->bothify('SKU-####-??')),
            $faker->sentence(3),
            new Money($faker->numberBetween(100, 100_000), 'EUR'),
            $category,
        );
        $this->entityManager->persist($category);
        $this->entityManager->persist($this->product);
    }

    #[Test]
    public function a_saved_stock_item_can_be_loaded_by_its_product_id(): void
    {
        $this->repository->save(new StockItem($this->product));
        $this->entityManager->flush();
        $this->entityManager->clear();

        $loaded = $this->repository->get($this->product->id());

        self::assertSame($this->product->id()->value, $loaded->productId()->value);
        self::assertSame($this->product->sku()->value, $loaded->product()->sku()->value);
        self::assertSame(0, $loaded->onHand());
        self::assertSame(0, $loaded->reserved());
        self::assertSame(
            ['on_hand' => 0, 'reserved' => 0],
            $this->entityManager->getConnection()->fetchAssociative(
                'SELECT on_hand, reserved FROM stock_items WHERE product_id = ?',
                [$this->product->id()->value],
            ),
        );
    }

    #[Test]
    public function get_many_for_update_returns_the_stock_items_by_product_id(): void
    {
        $this->repository->save(new StockItem($this->product));
        $this->entityManager->flush();
        $this->entityManager->clear();

        $stockItems = $this->repository->getManyForUpdate([$this->product->id()]);

        self::assertSame([$this->product->id()->value], array_keys($stockItems));
        self::assertSame(0, $stockItems[$this->product->id()->value]->onHand());
    }

    #[Test]
    public function a_stock_item_loaded_for_update_can_be_changed_and_saved(): void
    {
        $this->repository->save(new StockItem($this->product));
        $this->entityManager->flush();
        $this->entityManager->clear();

        // The test runs inside a transaction (DatabaseTestCase), which a lock needs.
        $this->repository->getForUpdate($this->product->id())->adjust(5, StockMovementReason::Received);
        $this->entityManager->flush();
        $this->entityManager->clear();

        self::assertSame(5, $this->repository->get($this->product->id())->onHand());
    }

    #[Test]
    public function get_for_update_throws_when_the_product_has_no_stock_item(): void
    {
        $this->entityManager->flush();

        $this->expectException(StockItemNotFoundException::class);

        $this->repository->getForUpdate($this->product->id());
    }

    #[Test]
    public function get_throws_when_the_product_has_no_stock_item(): void
    {
        $this->entityManager->flush();

        $this->expectException(StockItemNotFoundException::class);

        $this->repository->get($this->product->id());
    }

    #[Test]
    public function the_database_allows_only_one_stock_item_per_product(): void
    {
        $this->repository->save(new StockItem($this->product));
        $this->entityManager->flush();

        // Plain SQL: Doctrine itself already refuses a second entity with the same ID.
        $this->expectException(UniqueConstraintViolationException::class);

        $this->entityManager->getConnection()->executeStatement(
            'INSERT INTO stock_items (product_id, on_hand, reserved) VALUES (?, 0, 0)',
            [$this->product->id()->value],
        );
    }

    #[Test]
    public function the_database_rejects_a_stock_item_for_an_unknown_product(): void
    {
        $this->expectException(ForeignKeyConstraintViolationException::class);

        $this->entityManager->getConnection()->executeStatement(
            'INSERT INTO stock_items (product_id, on_hand, reserved) VALUES (?, 0, 0)',
            [ProductId::generate()->value],
        );
    }
}
