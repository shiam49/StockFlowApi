<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Database;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Faker\Factory;
use Faker\Generator;
use Makamay\StockFlow\Application\Product\ProductNotFoundException;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Infrastructure\Doctrine\ProductRepository;
use PHPUnit\Framework\Attributes\Test;

final class ProductRepositoryTest extends DatabaseTestCase
{
    private ProductRepository $repository;

    private Generator $faker;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new ProductRepository($this->entityManager);
        $this->faker = Factory::create();

        // Every product needs a saved category (foreign key).
        $this->category = new Category(CategoryId::generate(), $this->faker->company());
        $this->entityManager->persist($this->category);
    }

    #[Test]
    public function a_saved_product_can_be_loaded_by_its_id(): void
    {
        $product = $this->product(Sku::fromString($this->faker->bothify('SKU-####-??')));

        $this->repository->save($product);
        $this->flushAndForget();

        $loaded = $this->repository->get($product->id());

        self::assertNotSame($product, $loaded);
        self::assertSame($product->id()->value, $loaded->id()->value);
        self::assertSame($product->sku()->value, $loaded->sku()->value);
        self::assertSame($product->name(), $loaded->name());
        self::assertEquals($product->price(), $loaded->price());
        self::assertSame($this->category->id()->value, $loaded->category()->id()->value);
        self::assertTrue($loaded->isActive());
    }

    #[Test]
    public function get_throws_when_the_product_does_not_exist(): void
    {
        $this->expectException(ProductNotFoundException::class);

        $this->repository->get(ProductId::generate());
    }

    #[Test]
    public function exists_with_sku_finds_only_saved_skus(): void
    {
        $this->repository->save($this->product(Sku::fromString('TSH-BLK-M')));
        $this->flushAndForget();

        self::assertTrue($this->repository->existsWithSku(Sku::fromString('tsh-blk-m')));
        self::assertFalse($this->repository->existsWithSku(Sku::fromString('TSH-BLK-L')));
    }

    #[Test]
    public function the_database_rejects_a_second_product_with_the_same_sku(): void
    {
        $sku = Sku::fromString($this->faker->bothify('SKU-####-??'));
        $this->repository->save($this->product($sku));
        $this->repository->save($this->product($sku));

        $this->expectException(UniqueConstraintViolationException::class);

        $this->entityManager->flush();
    }

    private function product(Sku $sku): Product
    {
        return new Product(
            ProductId::generate(),
            $sku,
            $this->faker->sentence(3),
            new Money($this->faker->numberBetween(100, 100_000), 'EUR'),
            $this->category,
        );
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
