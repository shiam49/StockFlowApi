<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Database;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Faker\Factory;
use Faker\Generator;
use Makamay\StockFlow\Application\Product\ProductFilter;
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

    #[Test]
    public function search_filters_by_category_and_active_and_returns_the_oldest_first(): void
    {
        $otherCategory = new Category(CategoryId::generate(), $this->faker->company());
        $this->entityManager->persist($otherCategory);

        $first = $this->product(Sku::fromString('AAA-1'));
        $inOtherCategory = $this->product(Sku::fromString('BBB-2'), $otherCategory);
        $inactive = $this->product(Sku::fromString('CCC-3'));
        $last = $this->product(Sku::fromString('DDD-4'));
        foreach ([$last, $inactive, $inOtherCategory, $first] as $product) {
            $this->repository->save($product);
        }
        $this->entityManager->flush();

        // Products can't be deactivated yet (step 30), so set the column directly.
        $this->entityManager->getConnection()->executeStatement(
            'UPDATE products SET active = 0 WHERE id = ?',
            [$inactive->id()->value],
        );
        $this->entityManager->clear();

        self::assertSame(['AAA-1', 'BBB-2', 'CCC-3', 'DDD-4'], $this->skus(new ProductFilter()));
        self::assertSame(['AAA-1', 'CCC-3', 'DDD-4'], $this->skus(new ProductFilter(categoryId: $this->category->id())));
        self::assertSame(['AAA-1', 'BBB-2', 'DDD-4'], $this->skus(new ProductFilter(active: true)));
        self::assertSame(['CCC-3'], $this->skus(new ProductFilter(active: false)));
        self::assertSame(['AAA-1', 'DDD-4'], $this->skus(new ProductFilter($this->category->id(), true)));
        self::assertSame([], $this->skus(new ProductFilter(categoryId: CategoryId::generate())));
    }

    #[Test]
    public function search_returns_at_most_limit_products_after_the_given_one(): void
    {
        $products = [];
        foreach (['AAA-1', 'BBB-2', 'CCC-3', 'DDD-4', 'EEE-5'] as $sku) {
            $products[] = $this->product(Sku::fromString($sku));
        }
        foreach (array_reverse($products) as $product) {
            $this->repository->save($product);
        }
        $this->flushAndForget();

        self::assertSame(['AAA-1', 'BBB-2'], $this->skus(new ProductFilter(), 2));
        self::assertSame(['CCC-3', 'DDD-4'], $this->skus(new ProductFilter(), 2, $products[1]->id()));
        self::assertSame(['EEE-5'], $this->skus(new ProductFilter(), 2, $products[3]->id()));
        self::assertSame([], $this->skus(new ProductFilter(), 2, $products[4]->id()));
    }

    /**
     * @param positive-int $limit
     *
     * @return list<string>
     */
    private function skus(ProductFilter $filter, int $limit = 100, ?ProductId $after = null): array
    {
        return array_map(static fn(Product $product): string => $product->sku()->value, $this->repository->search($filter, $limit, $after));
    }

    private function product(Sku $sku, ?Category $category = null): Product
    {
        return new Product(
            ProductId::generate(),
            $sku,
            $this->faker->sentence(3),
            new Money($this->faker->numberBetween(100, 100_000), 'EUR'),
            $category ?? $this->category,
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
