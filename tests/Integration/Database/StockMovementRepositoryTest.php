<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Database;

use Faker\Factory;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Inventory\StockItem;
use Makamay\StockFlow\Domain\Inventory\StockMovement;
use Makamay\StockFlow\Domain\Inventory\StockMovementReason;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Infrastructure\Doctrine\StockMovementRepository;
use PHPUnit\Framework\Attributes\Test;

final class StockMovementRepositoryTest extends DatabaseTestCase
{
    private StockMovementRepository $repository;

    private StockItem $stockItem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new StockMovementRepository($this->entityManager);

        // Every movement needs a saved product (foreign key), and every
        // product a saved category.
        $faker = Factory::create();
        $category = new Category(CategoryId::generate(), $faker->company());
        $product = new Product(
            ProductId::generate(),
            Sku::fromString($faker->bothify('SKU-####-??')),
            $faker->sentence(3),
            new Money($faker->numberBetween(100, 100_000), 'EUR'),
            $category,
        );
        $this->stockItem = new StockItem($product);
        $this->entityManager->persist($category);
        $this->entityManager->persist($product);
        $this->entityManager->persist($this->stockItem);
    }

    #[Test]
    public function a_saved_movement_is_stored_with_all_its_details(): void
    {
        $this->stockItem->adjust(10, StockMovementReason::Received);
        $movement = $this->stockItem->adjust(-3, StockMovementReason::Damaged);

        $this->repository->save($movement);
        $this->entityManager->flush();

        self::assertSame(
            [
                'product_id' => $this->stockItem->productId()->value,
                'quantity_change' => -3,
                'reason' => 'damaged',
                'on_hand_after' => 7,
                'occurred_at' => $movement->occurredAt()->format('Y-m-d H:i:s'),
            ],
            $this->entityManager->getConnection()->fetchAssociative(
                'SELECT product_id, quantity_change, reason, on_hand_after, occurred_at FROM stock_movements WHERE id = ?',
                [$movement->id()->value],
            ),
        );
    }

    #[Test]
    public function a_saved_movement_can_be_loaded_with_its_reason_as_an_enum(): void
    {
        $movement = $this->stockItem->adjust(4, StockMovementReason::Correction);
        $this->repository->save($movement);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $loaded = $this->entityManager->find(StockMovement::class, $movement->id()->value);

        self::assertInstanceOf(StockMovement::class, $loaded);
        self::assertNotSame($movement, $loaded);
        self::assertSame(StockMovementReason::Correction, $loaded->reason());
        self::assertSame(4, $loaded->quantityChange());
        self::assertSame(4, $loaded->onHandAfter());
        self::assertSame($movement->occurredAt()->format('Y-m-d H:i:s'), $loaded->occurredAt()->format('Y-m-d H:i:s'));
        self::assertSame($this->stockItem->productId()->value, $loaded->productId()->value);
    }
}
